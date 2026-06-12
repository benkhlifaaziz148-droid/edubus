<?php
// Modal for real-time messaging/chat with MQTT
?>
<div class="overlay" id="modal-messagerie">
    <div class="modal" style="max-width: 650px; height: 700px; display: flex; flex-direction: column; padding: 0; gap: 0;">
        <div class="modal-header">
            <h2 class="modal-title" style="margin: 0;"><i class="fas fa-comments"></i> Messagerie Temps Réel (MQTT)</h2>
            <button type="button" class="modal-close" onclick="document.getElementById('modal-messagerie').classList.remove('show')"><i class="fas fa-times"></i></button>
        </div>

        <!-- Messages Container -->
        <div id="messages-container" style="flex: 1; overflow-y: auto; padding: 20px; background: var(--bg); border-bottom: 1px solid var(--border);">
            <div style="text-align: center; color: var(--text2); padding: 40px 0;">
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
                    style="flex: 1; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-family: 'DM Sans', sans-serif; background: var(--surface); color: var(--text);"
                    autocomplete="off"
                />
                <button 
                    type="button"
                    id="send-message-btn" 
                    class="btn btn-primary" 
                    style="padding: 10px 16px; border-radius: 8px; white-space: nowrap;"
                    onclick="sendMessage()"
                >
                    <i class="fas fa-paper-plane"></i> Envoyer
                </button>
            </div>
            <div id="connection-status" style="font-size: 0.75rem; color: var(--text2); margin-top: 8px;">
                <span id="mqtt-status-indicator" style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--warning); margin-right: 6px;"></span>
                <span id="mqtt-status-text">Déconnecté</span>
            </div>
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
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-weight: 600;
    color: white;
    font-size: 0.75rem;
}

.message-content {
    flex: 1;
}

.message-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}

.message-name {
    font-weight: 600;
    color: var(--text);
    font-size: 0.9rem;
}

.message-time {
    font-size: 0.75rem;
    color: var(--text2);
}

.message-text {
    background: var(--surface2);
    padding: 10px 12px;
    border-radius: 8px;
    color: var(--text);
    font-size: 0.9rem;
    word-wrap: break-word;
    max-width: 300px;
}

.message-item.own .message-text {
    background: var(--accent);
    color: white;
    border-radius: 8px 2px 8px 8px;
}

.message-item.own {
    flex-direction: row-reverse;
}

.message-item.system .message-text {
    background: transparent;
    color: var(--text2);
    font-size: 0.8rem;
    font-style: italic;
    text-align: center;
    max-width: none;
}

.message-item.system {
    justify-content: center;
    margin: 12px 0;
}
</style>
