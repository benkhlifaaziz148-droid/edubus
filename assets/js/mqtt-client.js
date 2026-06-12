// MQTT Client for EduBus Messaging
// Connects to HiveMQ public broker on topic: edubus

class MQTTClient {
    constructor() {
        const cfg = (typeof window !== 'undefined' && window.EDUBUS_MQTT_CONFIG) ? window.EDUBUS_MQTT_CONFIG : {};
        this.client = null;
        this.connected = false;
        this.topic = cfg.topic || 'edubus/chat';
        // IMPORTANT: MQTT requires clientId uniqueness. If you reuse the same
        // clientId as the HiveMQ Web Dashboard (or another tab), the broker will
        // kick one connection, causing "Socket closed".
        this.clientId = this.generateClientId();
        this.username = cfg.username || '';
        this.password = cfg.password || '';
        this.displayName = 'Admin';
        this.brokerAddress = cfg.host || 'mqtt-dashboard.com';
        this.websocketPort = Number.isFinite(Number(cfg.websocketPort))
            ? Number(cfg.websocketPort)
            : (Number.isFinite(Number(cfg.port)) ? Number(cfg.port) : 8884);
        this.websocketPath = (typeof cfg.websocketPath === 'string' && cfg.websocketPath.trim() !== '')
            ? cfg.websocketPath
            : '/mqtt';
        this.tcpPort = Number.isFinite(Number(cfg.tcpPort)) ? Number(cfg.tcpPort) : 1883;
        this.tlsPort = Number.isFinite(Number(cfg.tlsPort)) ? Number(cfg.tlsPort) : 8883;
        this.brokerPort = this.websocketPort;
        this.useSSL = (cfg.useSSL !== undefined) ? !!cfg.useSSL : true;
        this.messageHistory = [];
        this.maxMessages = 100;
        this.seenMessageIds = new Set();
        this.seenMessageQueue = [];
        this.maxSeenMessageIds = 500;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 3000;
        this._lastConnectStartedAt = 0;
        this.historyLoaded = false;

        this.updateConnectionDetailsCard();
    }

    generateClientId() {
        // Keep it short-ish and unique.
        const rand = Math.random().toString(16).slice(2, 10);
        return `edubus-admin-${rand}-${Date.now().toString(16)}`;
    }

    // Initialize and connect to HiveMQ Cloud
    connect() {
        this._lastConnectStartedAt = Date.now();
        console.log('MQTT: Initializing connection...');
        console.log('MQTT: ClientID:', this.clientId);
        console.log('MQTT: Topic:', this.topic);
        console.log('MQTT: Broker:', this.brokerAddress + ':' + this.brokerPort, 'Path:', this.websocketPath, 'SSL:', this.useSSL);
        
        const brokerAddress = this.brokerAddress;
        const brokerPort = this.brokerPort;
        
        try {
            console.log('MQTT: Creating client for', brokerAddress + ':' + brokerPort);

            // Clean up any previous client instance before creating a new one
            try {
                if (this.client) {
                    this.client.onConnectionLost = null;
                    this.client.onMessageArrived = null;
                    if (this.connected) {
                        this.client.disconnect();
                    }
                }
            } catch (e) {
                // ignore cleanup errors
            }

            // Create MQTT client
            this.client = new Paho.MQTT.Client(brokerAddress, brokerPort, this.websocketPath, this.clientId);
            console.log('MQTT: Client created successfully');
            
            // Set up handlers
            this.client.onConnectionLost = (responseObject) => this.onConnectionLost(responseObject);
            this.client.onMessageArrived = (message) => this.onMessageArrived(message);
            
            // Connect options
            const connectOptions = {
                useSSL: this.useSSL,
                onSuccess: () => this.onConnected(),
                onFailure: (error) => this.onConnectFailure(error),
                cleanSession: true,
                keepAliveInterval: 60,
                timeout: 30,
                invocationContext: { state: 'connecting' }
            };

            // Only include credentials if provided (public repo safety)
            if (this.username) connectOptions.userName = this.username;
            if (this.password) connectOptions.password = this.password;
            
            console.log('MQTT: Attempting connection...', connectOptions);
            this.client.connect(connectOptions);
            
            // Add a fallback timeout
            setTimeout(() => {
                if (!this.connected) {
                    console.error('MQTT: Connection timeout after 10s');
                    this.scheduleReconnect();
                }
            }, 10000);
            
        } catch (error) {
            console.error('MQTT: Connection error:', error);
            this.updateStatus(false);
            this.scheduleReconnect();
        }
    }

    onConnected() {
        console.log('MQTT: Connected successfully');
        this.connected = true;
        this.reconnectAttempts = 0;
        this.updateStatus(true);
        
        // Subscribe to the topic
        try {
            this.client.subscribe(this.topic, {
                onSuccess: () => console.log('MQTT: Subscribed to topic: ' + this.topic),
                onFailure: (error) => console.error('MQTT: Subscribe failed:', error)
            });
        } catch (error) {
            console.error('MQTT: Subscription error:', error);
        }

        // Load DB history once connected (so refresh keeps previous messages)
        // Only do this if the chat UI exists on the current page.
        if (document.getElementById('messages-container')) {
            if (!this.historyLoaded) {
                this.loadHistoryFromDb();
            } else {
                this.clearPlaceholder();
            }
        }
    }

    onConnectFailure(error) {
        console.error('MQTT: Connection failed:', error);
        console.error('MQTT: Error code:', error.errorCode);
        console.error('MQTT: Error message:', error.errorMessage);
        this.connected = false;
        this.updateStatus(false);
        this.scheduleReconnect();
    }

    onConnectionLost(responseObject) {
        console.warn('MQTT: Connection lost:', responseObject);
        console.error('MQTT: Error Code:', responseObject.errorCode);
        console.error('MQTT: Error Message:', responseObject.errorMessage);
        
        // Log more details
        if (responseObject.errorCode === 4) {
            console.error('MQTT: Error 4 = Bad username or password!');
        } else if (responseObject.errorCode === 5) {
            console.error('MQTT: Error 5 = Not authorized (ACL issue)');
        }
        
        this.connected = false;
        this.updateStatus(false);
        
        if (responseObject.errorCode !== 0) {
            console.error('MQTT: Unexpected disconnection:', responseObject.errorMessage);

            // Most common cause here: duplicated clientId (dashboard/tab). Hint + recover.
            if (responseObject.errorCode === 8) {
                const elapsedMs = Date.now() - (this._lastConnectStartedAt || Date.now());
                console.warn('MQTT: Socket closed (errorCode=8). This is often caused by a duplicated clientId.');
                if (elapsedMs < 5000) {
                    this.addSystemMessage('Déconnexion: "Socket closed". Vérifiez que le clientId est unique (ne pas utiliser le même que le Dashboard).');
                } else {
                    this.addSystemMessage('Déconnexion: "Socket closed". Reconnexion en cours...');
                }
            } else {
                this.addSystemMessage(`Déconnecté: ${responseObject.errorMessage || 'Erreur réseau'}`);
            }

            // If we suspect a clientId collision, rotate the clientId before reconnect.
            if (responseObject.errorCode === 8) {
                this.clientId = this.generateClientId();
                console.log('MQTT: Rotated clientId for reconnect:', this.clientId);
            }

            this.scheduleReconnect();
        }
    }

    onMessageArrived(message) {
        console.log('MQTT: Message received from broker:', message);
        
        try {
            const payload = message.payloadString;
            console.log('MQTT: Message payload string:', payload);

            // Accept JSON (our app) AND plain text (HiveMQ Web Client often sends raw text)
            let data;
            try {
                data = JSON.parse(payload);
            } catch (e) {
                data = {
                    sender: 'Utilisateur',
                    text: payload,
                    timestamp: new Date().toISOString()
                };
            }

            if (typeof data === 'string') {
                data = { sender: 'Utilisateur', text: data, timestamp: new Date().toISOString() };
            }

            // Normalize alternative sender keys from mobile clients
            if (!data.sender) {
                data.sender = data.senderName || data.displayName || data.fullName || data.name || 'Utilisateur';
            }

            console.log('MQTT: Normalized message data:', data);

            // Add message to history (with dedup)
            this.addMessage(data, false);
            
            // Trigger callback if exists
            if (window.onMQTTMessageArrived && typeof window.onMQTTMessageArrived === 'function') {
                window.onMQTTMessageArrived(data);
            }
        } catch (error) {
            console.error('MQTT: Error parsing message:', error);
        }
    }

    publish(text) {
        if (!this.connected) {
            console.warn('MQTT: Not connected, cannot publish');
            alert('Connection MQTT non établie. Reconnexion en cours...');
            return false;
        }

        try {
            const timestamp = new Date();
            const messageData = {
                messageId: `${this.clientId}-${timestamp.getTime()}-${Math.random().toString(16).slice(2, 10)}`,
                sender: this.displayName,
                text: text,
                timestamp: timestamp.toISOString(),
                displayTime: this.formatTime(timestamp)
            };

            const message = new Paho.MQTT.Message(JSON.stringify(messageData));
            message.destinationName = this.topic;
            message.qos = 1;
            message.retained = false;

            this.client.send(message);
            console.log('MQTT: Message published');
            
            // Add to local UI immediately.
            // NOTE: broker will echo it back to our subscription; we dedup by messageId.
            this.addMessage(messageData, true);
            return true;
        } catch (error) {
            console.error('MQTT: Publish error:', error);
            return false;
        }
    }

    addMessage(data, isOwn = false, options = {}) {
        console.log('MQTT: addMessage called with:', data, 'isOwn:', isOwn);

        const messageId = options.messageId || data.messageId || data.message_id || data.id || this.fallbackMessageId(data);
        if (!options.skipDedup && messageId && this.seenMessageIds.has(String(messageId))) {
            console.log('MQTT: Duplicate message ignored:', messageId);
            return;
        }

        if (messageId && !options.skipDedup) {
            this.markMessageSeen(String(messageId));
        }
        
        const message = {
            messageId: messageId ? String(messageId) : undefined,
            sender: data.sender || data.displayName || 'Unknown',
            text: data.text || '',
            timestamp: data.timestamp || new Date().toISOString(),
            displayTime: data.displayTime || this.formatTime(new Date(data.timestamp)),
            isOwn: isOwn || data.sender === this.displayName || data.sender === this.username
        };

        if (!options.skipHistory) {
            this.messageHistory.push(message);
        }
        
        // Keep only last N messages
        if (this.messageHistory.length > this.maxMessages) {
            this.messageHistory.shift();
        }

        console.log('MQTT: Message added to history. Total in history:', this.messageHistory.length);
        // Render message
        this.renderMessage(message);

        // Persist (best-effort) so messages remain after refresh
        if (!options.skipPersist) {
            this.saveMessageToDb(message);
        }
    }

    addSystemMessage(text) {
        const message = {
            sender: 'SYSTEM',
            text: text,
            isSystem: true
        };
        
        console.log('MQTT: Adding system message:', message);
        this.renderMessage(message);
    }

    renderMessage(message) {
        const container = document.getElementById('messages-container');
        console.log('MQTT: renderMessage - Looking for container:', container);
        
        if (!container) {
            console.error('MQTT: Messages container not found! Make sure you\'re on the Messagerie page, not the modal');
            return;
        }

        this.clearPlaceholder(container);

        console.log('MQTT: Rendering message:', message);
        const messageEl = document.createElement('div');
        messageEl.className = 'message-item' + (message.isOwn ? ' own' : '') + (message.isSystem ? ' system' : '');

        if (message.isSystem) {
            messageEl.innerHTML = `<div class="message-text">${escapeHtml(message.text)}</div>`;
        } else {
            const avatar = this.getAvatar(message.sender);
            const color = this.getColorForUser(message.sender);
            
            messageEl.innerHTML = `
                <div class="message-avatar" style="background: ${color};">${avatar}</div>
                <div class="message-content">
                    <div class="message-header">
                        <span class="message-name">${escapeHtml(message.sender)}</span>
                        <span class="message-time">${message.displayTime}</span>
                    </div>
                    <div class="message-text">${escapeHtml(message.text)}</div>
                </div>
            `;
        }

        container.appendChild(messageEl);
        container.scrollTop = container.scrollHeight;
        console.log('MQTT: Message rendered successfully. Total messages:', container.children.length);
    }

    clearPlaceholder(containerEl) {
        const container = containerEl || document.getElementById('messages-container');
        if (!container) return;

        // Only clear the initial "Connexion..." placeholder once.
        if (container.dataset && container.dataset.mqttCleared === '1') return;

        const placeholder = container.querySelector('.mqtt-placeholder');
        if (placeholder) {
            placeholder.remove();
        } else {
            // Fallback: if container still contains only the initial spinner block, clear it.
            if (container.children.length === 1 && container.textContent.includes('Connexion au serveur MQTT')) {
                container.innerHTML = '';
            }
        }

        if (container.dataset) container.dataset.mqttCleared = '1';
    }

    markMessageSeen(messageId) {
        this.seenMessageIds.add(messageId);
        this.seenMessageQueue.push(messageId);

        // Evict old ids to keep memory bounded
        while (this.seenMessageQueue.length > this.maxSeenMessageIds) {
            const oldId = this.seenMessageQueue.shift();
            if (oldId) this.seenMessageIds.delete(oldId);
        }
    }

    fallbackMessageId(data) {
        const sender = (data && (data.sender || data.displayName)) ? String(data.sender || data.displayName) : 'unknown';
        const text = (data && data.text) ? String(data.text) : '';
        const ts = (data && data.timestamp) ? String(data.timestamp) : '';
        return `h-${this.simpleHash(`${sender}|${ts}|${text}`)}`;
    }

    simpleHash(str) {
        // djb2
        let hash = 5381;
        for (let i = 0; i < str.length; i++) {
            hash = ((hash << 5) + hash) + str.charCodeAt(i);
            hash = hash & 0xFFFFFFFF;
        }
        return (hash >>> 0).toString(16);
    }

    async loadHistoryFromDb() {
        try {
            console.log('MQTT: Loading history from DB...');
            const form = new FormData();
            form.append('action', 'get_messages');
            form.append('topic', this.topic);
            form.append('limit', '1000');

            const res = await fetch('handlers/messagerie-handler.php', {
                method: 'POST',
                body: form
            });

            const json = await res.json();
            if (!json || !json.success) {
                console.warn('MQTT: DB history load failed:', json);
                this.clearPlaceholder();
                this.historyLoaded = true;
                return;
            }

            const messages = Array.isArray(json.messages) ? json.messages : [];
            if (messages.length === 0) {
                this.clearPlaceholder();
                this.historyLoaded = true;
                return;
            }

            // Render history in chronological order
            for (const row of messages) {
                const createdAt = row.created_at ? new Date(row.created_at) : new Date();
                const data = {
                    messageId: row.message_uid ? String(row.message_uid) : `db:${row.id}`,
                    sender: row.sender,
                    text: row.text,
                    timestamp: createdAt.toISOString(),
                    displayTime: this.formatTime(createdAt)
                };

                this.addMessage(data, false, { skipPersist: true });
            }

            this.historyLoaded = true;
            console.log('MQTT: DB history loaded:', messages.length);
        } catch (e) {
            console.warn('MQTT: DB history load error:', e);
            this.clearPlaceholder();
            this.historyLoaded = true;
        }
    }

    async saveMessageToDb(message) {
        // Don't persist system messages
        if (!message || message.isSystem) return;

        // Only persist when the chat UI is present to avoid other pages spamming writes
        if (!document.getElementById('messages-container')) return;

        try {
            const form = new FormData();
            form.append('action', 'send_message');
            form.append('sender', message.sender || 'admin');
            form.append('text', message.text || '');
            form.append('topic', this.topic);
            if (message.messageId) form.append('message_id', message.messageId);
            if (message.timestamp) form.append('timestamp', message.timestamp);

            const res = await fetch('handlers/messagerie-handler.php', {
                method: 'POST',
                body: form
            });

            if (!res.ok) {
                console.warn('MQTT: DB save failed with status:', res.status);
                return;
            }

            // Best-effort: read response (helps debugging + confirms save)
            try {
                const json = await res.json();
                if (!json || !json.success) {
                    console.warn('MQTT: DB save returned non-success:', json);
                } else {
                    console.log('MQTT: DB saved message:', json);
                }
            } catch (e) {
                // ignore non-JSON response
            }
        } catch (e) {
            console.warn('MQTT: DB save error:', e);
        }
    }

    getAvatar(sender) {
        return sender.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
    }

    getColorForUser(sender) {
        const colors = ['#3b82f6', '#06b6d4', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#84cc16', '#f97316', '#14b8a6'];
        let hash = 0;
        for (let i = 0; i < sender.length; i++) {
            hash = sender.charCodeAt(i) + ((hash << 5) - hash);
        }
        return colors[Math.abs(hash) % colors.length];
    }

    formatTime(date) {
        const now = new Date();
        const diff = now - date;
        const seconds = Math.floor(diff / 1000);
        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);

        if (seconds < 60) return 'À l\'instant';
        if (minutes < 60) return `Il y a ${minutes} min${minutes > 1 ? '' : ''}`;
        if (hours < 24) return `Il y a ${hours}h`;
        
        return date.toLocaleDateString('fr-FR');
    }

    updateStatus(connected) {
        const statusIndicator = document.getElementById('mqtt-status-indicator');
        const statusText = document.getElementById('mqtt-status-text');
        
        if (statusIndicator && statusText) {
            if (connected) {
                statusIndicator.style.background = 'var(--success)';
                statusText.textContent = 'Connecté';
                const btn = document.getElementById('send-message-btn');
                const input = document.getElementById('message-input');
                if (btn) btn.disabled = false;
                if (input) input.disabled = false;
            } else {
                statusIndicator.style.background = 'var(--warning)';
                statusText.textContent = 'Reconnexion en cours... (vérifiez la console F12)';
                const btn = document.getElementById('send-message-btn');
                const input = document.getElementById('message-input');
                if (btn) btn.disabled = true;
                if (input) input.disabled = true;
            }
        }
    }

    updateConnectionDetailsCard() {
        const brokerInfo = document.getElementById('mqtt-broker-info');
        const topicInfo = document.getElementById('mqtt-topic-info');
        const protocolInfo = document.getElementById('mqtt-protocol-info');

        if (brokerInfo) {
            brokerInfo.textContent = `${this.brokerAddress}:${this.brokerPort}${this.websocketPath || ''}`;
        }
        if (topicInfo) {
            topicInfo.textContent = this.topic;
        }
        if (protocolInfo) {
            protocolInfo.textContent = `MQTT v4 WebSocket${this.useSSL ? ' (WSS)' : ' (WS)'}`;
        }
    }

    scheduleReconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            console.log(`MQTT: Scheduling reconnect (attempt ${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            setTimeout(() => this.connect(), this.reconnectDelay);
        } else {
            console.error('MQTT: Max reconnection attempts reached');
            const statusText = document.getElementById('mqtt-status-text');
            if (statusText) {
                statusText.textContent = 'Déconnecté (erreur)';
            }
        }
    }

    disconnect() {
        if (this.client && this.connected) {
            this.client.disconnect();
            this.connected = false;
            this.updateStatus(false);
        }
    }
}

// Utility function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Global MQTT client instance
let mqttClient = null;

// Initialize MQTT on document ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('Initializing MQTT client...');
    
    // Check if Paho MQTT is loaded
    if (typeof Paho !== 'undefined' && typeof Paho.MQTT !== 'undefined') {
        console.log('Paho MQTT library loaded successfully');
        if (!mqttClient) {
            mqttClient = new MQTTClient();
            mqttClient.connect();
        } else {
            console.log('MQTT: Client already initialized, skipping re-init');
        }
    } else {
        console.error('MQTT: Paho MQTT library not loaded! Check if mqttws31.min.js is available');
        const container = document.getElementById('messages-container');
        if (container) {
            container.innerHTML = '<div style="text-align: center; color: var(--danger); padding: 20px;"><i class="fas fa-exclamation-triangle"></i> Erreur: Bibliothèque MQTT non chargée. Vérifiez la console (F12).</div>';
        }
    }
});

// Send message function
function sendMessage() {
    const input = document.getElementById('message-input');
    if (!input) return;

    const text = input.value.trim();
    if (text === '') return;

    if (mqttClient && mqttClient.connected) {
        if (mqttClient.publish(text)) {
            input.value = '';
            input.focus();
        }
    } else {
        alert('Non connecté au serveur MQTT. Vérifiez la console (F12) pour les détails.');
    }
}

// Allow Enter key to send
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('message-input');
    if (input) {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
    }
});
