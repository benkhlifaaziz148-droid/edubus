<?php
// Messagerie full page
?>
<div class="content<?= (isset($currentPage) && $currentPage==='messagerie') ? ' active' : '' ?>" id="page-messagerie">
    <div class="section-header">
        <div>
            <div class="section-title"><i class="fas fa-comments"></i> Messagerie Temps Réel</div>
            <div class="section-subtitle">Communication MQTT en direct avec votre équipe</div>
        </div>
    </div>

    <div class="card" style="height: calc(100vh - 200px); display: flex; flex-direction: column; padding: 0;">
        <!-- Messages Container -->
        <div id="messages-container" style="flex: 1; overflow-y: auto; padding: 20px; background: var(--bg); border-bottom: 1px solid var(--border);">
            <div class="mqtt-placeholder" style="text-align: center; color: var(--text2); padding: 40px 0;">
                <i class="fas fa-circle-notch" style="animation: spin 1s linear infinite; font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                <p>Connexion au serveur MQTT...</p>
            </div>
        </div>

        <!-- Input Area -->
        <div style="padding: 16px; border-top: 1px solid var(--border); background: var(--surface);">
            <div style="display: flex; gap: 8px; align-items: flex-end;">
                <input 
                    type="text" 
                    id="message-input" 
                    placeholder="Tapez votre message..." 
                    style="flex: 1; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-family: 'DM Sans', sans-serif; background: var(--surface2); color: var(--text); font-size: 0.95rem;"
                    autocomplete="off"
                />
                <button 
                    type="button"
                    id="send-message-btn" 
                    class="btn btn-primary" 
                    style="padding: 12px 24px; border-radius: 8px; white-space: nowrap;"
                    onclick="sendMessage()"
                >
                    <i class="fas fa-paper-plane"></i> Envoyer
                </button>
            </div>
            <div id="connection-status" style="font-size: 0.75rem; color: var(--text2); margin-top: 12px; display: flex; align-items: center; gap: 8px;">
                <span id="mqtt-status-indicator" style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--warning);"></span>
                <span id="mqtt-status-text">Déconnecté</span>
            </div>
        </div>
    </div>

    <!-- Info Section -->
    <div class="card" style="margin-top: 20px; padding: 16px;">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-info-circle"></i> À propos</div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px;">
            <div>
                <div style="font-weight: 600; color: var(--accent); margin-bottom: 8px;"><i class="fas fa-server"></i> Broker</div>
                <div id="mqtt-broker-info" style="color: var(--text2); font-size: 0.9rem;">mqtt-dashboard.com:8884/mqtt</div>
            </div>
            <div>
                <div style="font-weight: 600; color: var(--accent); margin-bottom: 8px;"><i class="fas fa-hashtag"></i> Topic</div>
                <div id="mqtt-topic-info" style="color: var(--text2); font-size: 0.9rem; font-family: monospace;">edubus/chat</div>
            </div>
            <div>
                <div style="font-weight: 600; color: var(--accent); margin-bottom: 8px;"><i class="fas fa-broadcast-tower"></i> Protocole</div>
                <div id="mqtt-protocol-info" style="color: var(--text2); font-size: 0.9rem;">MQTT v4 WebSocket (WSS)</div>
            </div>
            <div>
                <div style="font-weight: 600; color: var(--accent); margin-bottom: 8px;"><i class="fas fa-users"></i> Utilisateurs</div>
                <div style="color: var(--text2); font-size: 0.9rem;"><span id="user-count">0</span> connectés</div>
            </div>
        </div>
    </div>

    <style>
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .message-item {
        display: flex;
        gap: 12px;
        margin-bottom: 16px;
        animation: slideIn 0.3s ease-out;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .message-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-weight: 600;
        color: white;
        font-size: 0.8rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .message-content {
        flex: 1;
    }

    .message-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
    }

    .message-name {
        font-weight: 600;
        color: var(--text);
        font-size: 0.95rem;
    }

    .message-time {
        font-size: 0.75rem;
        color: var(--text2);
    }

    .message-text {
        background: var(--surface2);
        padding: 12px 14px;
        border-radius: 10px;
        color: var(--text);
        font-size: 0.95rem;
        word-wrap: break-word;
        max-width: 500px;
    }

    .message-item.own .message-text {
        background: var(--accent);
        color: white;
        border-radius: 10px 2px 10px 10px;
    }

    .message-item.own {
        flex-direction: row-reverse;
    }

    .message-item.own .message-avatar {
        order: -1;
    }

    .message-item.system .message-text {
        background: transparent;
        color: var(--text2);
        font-size: 0.85rem;
        font-style: italic;
        text-align: center;
        max-width: none;
    }

    .message-item.system {
        justify-content: center;
        margin: 16px 0;
    }
    </style>
</div>
