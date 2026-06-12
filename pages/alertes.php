<?php
// Alertes page markup from design
?>
<div class="content<?= (isset($currentPage) && $currentPage==='alertes') ? ' active' : '' ?>" id="page-alertes">
    <div class="section-header">
      <div><div class="section-title">Centre d'Alertes</div><div class="section-subtitle">Alertes de conducteurs</div></div>
      <button class="btn btn-secondary" onclick="clearAlerts()"><i class="fas fa-check-double"></i> Effacer les alertes</button>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-exclamation-triangle"></i> Alertes en temps réel</div>
        <div id="mqtt-alert-status" style="font-size:.85rem;color:var(--warning)">Connexion en cours...</div>
      </div>
      <div id="all-alerts" style="padding:16px;"></div>
    </div>
  </div>

<script>
(function() {
  if (typeof Paho === 'undefined' || typeof Paho.MQTT === 'undefined') {
    console.error('Paho MQTT library not loaded!');
    return;
  }

  let alertClient = null;
  const alerts = [];
  const maxAlerts = 200;
  const alertsApiUrl = 'api/alerts.php';

  function generateClientId() {
    const rand = Math.random().toString(16).slice(2, 10);
    return `edubus-alert-${rand}-${Date.now().toString(16)}`;
  }

  function connectAlertMQTT() {
    const brokerAddress = '9a84492e2533406896b90f9d6b430a3b.s1.eu.hivemq.cloud';
    const brokerPort = 8884;
    const clientId = generateClientId();
    const username = 'hivemq.webclient.1778678865367';
    const password = 'ra327oL1&vEIb.>pG:VK';
    const topic = 'driver/alert';

    console.log('Alert MQTT: Connecting to', brokerAddress + ':' + brokerPort, 'topic:', topic);

    try {
      alertClient = new Paho.MQTT.Client(brokerAddress, brokerPort, '/mqtt', clientId);
      
      alertClient.onConnectionLost = function(responseObject) {
        console.error('Alert MQTT: Connection lost:', responseObject);
        updateAlertStatus(false, 'Déconnecté - Reconnexion...');
        setTimeout(connectAlertMQTT, 3000);
      };

      alertClient.onMessageArrived = function(message) {
        console.log('Alert MQTT: Message received:', message.payloadString);
        handleAlertMessage(message.payloadString);
      };

      const connectOptions = {
        useSSL: true,
        userName: username,
        password: password,
        onSuccess: function() {
          console.log('Alert MQTT: Connected successfully');
          updateAlertStatus(true, 'Connecté');
          alertClient.subscribe(topic, {
            onSuccess: function() {
              console.log('Alert MQTT: Subscribed to topic:', topic);
            }
          });
        },
        onFailure: function(error) {
          console.error('Alert MQTT: Connection failed:', error);
          updateAlertStatus(false, 'Erreur de connexion');
          setTimeout(connectAlertMQTT, 5000);
        },
        cleanSession: true,
        keepAliveInterval: 60,
        timeout: 30
      };

      alertClient.connect(connectOptions);
    } catch (error) {
      console.error('Alert MQTT: Error initializing client:', error);
      updateAlertStatus(false, 'Erreur d\'initialisation');
    }
  }

  function updateAlertStatus(connected, text) {
    const statusEl = document.getElementById('mqtt-alert-status');
    if (statusEl) {
      statusEl.textContent = text;
      statusEl.style.color = connected ? 'var(--success)' : 'var(--danger)';
    }
  }

  function handleAlertMessage(payload) {
    let alertData;
    try {
      alertData = JSON.parse(payload);
    } catch (e) {
      alertData = {
        message: payload,
        timestamp: new Date().toISOString()
      };
    }

    const alert = {
      id: Date.now() + Math.random(),
      title: alertData.title || alertData.type || 'Alerte conducteur',
      message: alertData.message || alertData.alert || alertData.text || 'Alerte conducteur',
      timestamp: alertData.timestamp || new Date().toISOString(),
      level: alertData.level || 'warning',
      source: alertData.source || 'driver/alert'
    };

    alerts.unshift(alert);
    if (alerts.length > maxAlerts) {
      alerts.pop();
    }

    saveAlertToDb(alert);
    renderAlerts();
  }

  function saveAlertToDb(alert) {
    const body = new URLSearchParams({
      action: 'save_alert',
      title: alert.title || 'Alerte conducteur',
      message: alert.message || '',
      level: alert.level || 'warning',
      source: alert.source || 'driver/alert',
      created_at: alert.timestamp || new Date().toISOString()
    });

    fetch(alertsApiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body
    })
      .then(res => res.json())
      .then(json => {
        if (json && json.success && json.alert_id) {
          alert.id = json.alert_id;
          if (json.created_at) {
            alert.timestamp = json.created_at;
          }
        }
      })
      .catch(err => console.warn('Alertes: DB save failed', err));
  }

  function loadAlertsFromDb() {
    const body = new URLSearchParams({
      action: 'get_alerts',
      limit: String(maxAlerts),
      includeRead: '1'
    });

    fetch(alertsApiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body
    })
      .then(res => res.json())
      .then(json => {
        if (!json || !json.success || !Array.isArray(json.alerts)) return;
        alerts.length = 0;
        json.alerts.forEach(row => {
          alerts.push({
            id: row.id,
            title: row.title || 'Alerte conducteur',
            message: row.message || '',
            timestamp: row.created_at || new Date().toISOString(),
            level: row.level || 'warning',
            source: row.source || 'driver/alert'
          });
        });
        renderAlerts();
      })
      .catch(err => console.warn('Alertes: DB load failed', err));
  }

  function renderAlerts() {
    const container = document.getElementById('all-alerts');
    if (!container) return;

    if (alerts.length === 0) {
      container.innerHTML = '<div style="text-align:center;color:var(--text2);padding:20px;"><i class="fas fa-check-circle" style="font-size:2rem;margin-bottom:10px;display:block;color:var(--success)"></i>Aucune alerte pour le moment</div>';
      return;
    }

    container.innerHTML = alerts.map(alert => {
      const date = new Date(alert.timestamp);
      const timeStr = date.toLocaleTimeString('fr-FR');
      const dateStr = date.toLocaleDateString('fr-FR');
      
      return `
        <div style="background:var(--danger);padding:16px;border-radius:10px;margin-bottom:12px;box-shadow:0 2px 8px rgba(239,68,68,.2);">
          <div style="display:flex;align-items:center;gap:12px;">
            <i class="fas fa-exclamation-circle" style="color:#fff;font-size:1.5rem;"></i>
            <div style="flex:1;">
              <div style="color:#fff;font-weight:700;margin-bottom:4px;">${escapeHtml(alert.message)}</div>
              <div style="color:rgba(255,255,255,.8);font-size:.85rem;">${dateStr} à ${timeStr}</div>
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  window.clearAlerts = function() {
    const body = new URLSearchParams({ action: 'mark_read' });
    fetch(alertsApiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body
    }).finally(() => {
      alerts.length = 0;
      renderAlerts();
    });
  };

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  document.addEventListener('DOMContentLoaded', function() {
    loadAlertsFromDb();
    connectAlertMQTT();
  });
})();
</script>
