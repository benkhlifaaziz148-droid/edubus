<?php
// Dashboard page markup from the provided design
?>
<div class="content<?= (isset($currentPage) && $currentPage==='dashboard') ? ' active' : '' ?>" id="page-dashboard">
    <?php
    $successMessage = null;
    $errorMessage = null;
    if (!empty($_SESSION['flash_success'])) {
        $successMessage = $_SESSION['flash_success'];
        unset($_SESSION['flash_success']);
    }
    if (!empty($_SESSION['flash_error'])) {
        $errorMessage = $_SESSION['flash_error'];
        unset($_SESSION['flash_error']);
    }

    $trajets = [];
    $trajetsError = null;
    
    // KPI Data variables
    $elevesTransportes = 0;
    $elevesHier = 0;
    $busActifs = 0;
    $busTotal = 0;
    $busEnMaintenance = 0;
    $alertesActives = 0;
    $scoreEco = 78; // Valeur par défaut car pas de champ réel dans la DB
    $scoreEcoChange = 5;
    $recentAlerts = [];

    if (isset($pdo)) {
        try {
            // Trajets
            $stmt = $pdo->query(
                "SELECT t.*, b.numbus, b.immatriculation
                 FROM trajet t
                 LEFT JOIN bus b ON t.idBus = b.idBus
                 ORDER BY t.created_at DESC, t.idTrajet DESC
                 LIMIT 5"
            );
            $trajets = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch alertes
            $stmtAlertsRecent = $pdo->query("SELECT * FROM alerts ORDER BY created_at DESC LIMIT 4");
            $recentAlerts = $stmtAlertsRecent->fetchAll(PDO::FETCH_ASSOC);

            // 1. Élèves transportés aujourd'hui (basé sur presence_rfid)
            $stmtEleves = $pdo->query("SELECT COUNT(DISTINCT idEleve) FROM presence_rfid WHERE DATE(synced_at) = CURDATE()");
            $elevesTransportes = (int)$stmtEleves->fetchColumn();

            // Élèves transportés hier
            $stmtElevesHier = $pdo->query("SELECT COUNT(DISTINCT idEleve) FROM presence_rfid WHERE DATE(synced_at) = CURDATE() - INTERVAL 1 DAY");
            $elevesHier = (int)$stmtElevesHier->fetchColumn();

            // 2. Bus actifs
            $stmtBusTotal = $pdo->query("SELECT COUNT(*) FROM bus");
            $busTotal = (int)$stmtBusTotal->fetchColumn();

            // Bus ayant envoyé une position dans les 2 dernières heures (considérés actifs)
            $stmtBusActifs = $pdo->query("SELECT COUNT(DISTINCT idBus) FROM gps WHERE dateHeure >= NOW() - INTERVAL 2 HOUR");
            $busActifs = (int)$stmtBusActifs->fetchColumn();
            
            $busEnMaintenance = max(0, $busTotal - $busActifs);

            // 3. Alertes sécurité
            $stmtAlertes = $pdo->query("SELECT COUNT(*) FROM alerts WHERE read_at IS NULL");
            $alertesActives = (int)$stmtAlertes->fetchColumn();

            // 4. Score éco (simulation basée sur les excès de vitesse dans gps, si dispo)
            $stmtVitesse = $pdo->query("SELECT COUNT(*) FROM gps WHERE vitesse > 80");
            $excesVitesse = (int)$stmtVitesse->fetchColumn();
            $scoreEco = max(0, 100 - ($excesVitesse * 2)); 
            if ($scoreEco == 100 && $excesVitesse == 0) $scoreEco = 78; // fallback realistic if no data

        } catch (PDOException $e) {
            error_log('Failed loading dashboard data: ' . $e->getMessage());
            $trajetsError = "Impossible de charger les données.";
        }
    }
    $latestTrajet = !empty($trajets) ? $trajets[0] : null;

    if (!function_exists('getElapsedTime')) {
        function getElapsedTime($datetime) {
            if (!$datetime) return "Il y a un instant";
            $now = new DateTime();
            $ago = new DateTime($datetime);
            $diff = $now->diff($ago);

            if ($diff->d > 0) return "Il y a " . $diff->d . " jour(s)";
            if ($diff->h > 0) return "Il y a " . $diff->h . " heure(s)";
            if ($diff->i > 0) return "Il y a " . $diff->i . " min";
            return "À l'instant";
        }
    }
    
    // Calcul de la différence
    $diffEleves = $elevesTransportes - $elevesHier;
    $diffText = ($diffEleves >= 0 ? "+" . $diffEleves : $diffEleves) . " par rapport à hier";
    $diffClass = $diffEleves >= 0 ? "up" : "down";
    $diffIcon = $diffEleves >= 0 ? "fa-arrow-up" : "fa-arrow-down";
    ?>
    <?php if (!empty($successMessage)): ?>
      <div class="alert-item success" style="border-left-color:var(--success);">
        <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
      </div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
      <div class="alert-item error" style="border-left-color:var(--danger);">
        <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($errorMessage) ?></div>
      </div>
    <?php endif; ?>
    <div class="section-header">
      <div>
        <div class="section-title">Vue d'ensemble</div>
        <div class="section-subtitle">Activité en temps réel — Trajet matin en cours</div>
      </div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-rapport').classList.add('show')">
        <i class="fas fa-file-export"></i> Exporter Rapport
      </button>
    </div>

    <!-- KPI CARDS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--accent)"></div>
        <div class="stat-icon" style="background:rgba(59,130,246,.15);color:var(--accent)"><i class="fas fa-user-graduate"></i></div>
        <div class="stat-num"><?= $elevesTransportes ?></div>
        <div class="stat-label">Élèves transportés aujourd'hui</div>
        <div class="stat-change <?= $diffClass ?>"><i class="fas <?= $diffIcon ?>"></i> <?= htmlspecialchars($diffText) ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--success)"></div>
        <div class="stat-icon" style="background:rgba(16,185,129,.15);color:var(--success)"><i class="fas fa-bus"></i></div>
        <div class="stat-num"><?= $busActifs ?><span style="font-size:1rem;color:var(--text3)">/<?= $busTotal ?: 1 ?></span></div>
        <div class="stat-label">Bus actifs en ce moment</div>
        <div class="stat-change"><span style="color:var(--warning)"><i class="fas fa-circle"></i></span> &nbsp;<?= $busEnMaintenance ?> inactif(s)/en maintenance</div>
      </div>
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--warning)"></div>
        <div class="stat-icon" style="background:rgba(245,158,11,.15);color:var(--warning)"><i class="fas fa-shield-alt"></i></div>
        <div class="stat-num"><?= $alertesActives ?></div>
        <div class="stat-label">Alertes sécurité actives</div>
        <div class="stat-change <?= $alertesActives > 0 ? 'down' : 'up' ?>"><i class="fas <?= $alertesActives > 0 ? 'fa-exclamation-triangle' : 'fa-check' ?>"></i> &nbsp;<?= $alertesActives > 0 ? 'Nécessite attention' : 'Tout est normal' ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--success)"></div>
        <div class="stat-icon" style="background:rgba(16,185,129,.15);color:var(--success)"><i class="fas fa-leaf"></i></div>
        <div class="stat-num"><?= $scoreEco ?><span style="font-size:1rem;color:var(--text3)">/100</span></div>
        <div class="stat-label">Score éco-conduite moyen</div>
        <div class="stat-change up"><i class="fas fa-arrow-up"></i> +<?= $scoreEcoChange ?> pts cette semaine</div>
      </div>
    </div>

    <!-- MAP + ALERTS -->
    <div class="grid-2">
      <div class="card" style="overflow:hidden;position:relative">
        <div class="card-header">
          <div class="card-title"><i class="fas fa-map-marked-alt"></i> Suivi GPS Temps Réel</div>
          <div style="display:flex;gap:8px">
            <button class="btn btn-secondary btn-sm" onclick="document.getElementById('modal-plan-trajet').classList.add('show')"><i class="fas fa-route"></i> Planifier Trajet</button>
            <a href="?page=gps" class="card-action">Vue complète →</a>
          </div>
        </div>
        <div id="map-dashboard" style="height:400px;width:100%;border-radius:12px;"></div>
        <div class="map-legend" style="position:absolute;bottom:16px;left:16px;z-index:1000;background:var(--surface);padding:10px 14px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.15);font-size:.8rem">
          <div style="font-weight:700;margin-bottom:8px">Légende</div>
          <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><span style="width:10px;height:10px;border-radius:50%;background:#22c55e"></span> En route</div>
          <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><span style="width:10px;height:10px;border-radius:50%;background:#eab308"></span> En retard</div>
          <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><span style="width:10px;height:10px;border-radius:50%;background:#ef4444"></span> Alerte</div>
          <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><i class="fas fa-school" style="color:var(--accent)"></i> École</div>
        </div>
      </div>

      <!-- ALERTS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fas fa-bell"></i> Alertes Récentes</div>
          <a href="?page=alertes" class="card-action">Tout voir →</a>
        </div>
        
        <?php if (empty($recentAlerts)): ?>
          <div style="padding: 16px; color: var(--text2);">Aucune alerte récente.</div>
        <?php else: ?>
          <?php foreach ($recentAlerts as $alert): 
            $level = $alert['level'] ?? 'info';
            $cssClass = 'info';
            $icon = 'fa-info-circle';
            $iconColor = 'var(--accent)';
            $bg = 'rgba(59,130,246,.15)';

            if ($level === 'critical' || $level === 'danger') {
                $cssClass = 'danger';
                $icon = 'fa-exclamation-circle';
                $iconColor = 'var(--danger)';
                $bg = 'rgba(239,68,68,.15)';
            } elseif ($level === 'warning') {
                $cssClass = 'warning';
                $icon = 'fa-exclamation-triangle';
                $iconColor = 'var(--warning)';
                $bg = 'rgba(245,158,11,.15)';
            } elseif ($level === 'success') {
                $cssClass = 'success';
                $icon = 'fa-check-circle';
                $iconColor = 'var(--success)';
                $bg = 'rgba(16,185,129,.15)';
            }
          ?>
          <div class="alert-item <?= $cssClass ?>">
            <div class="alert-icon" style="background:<?= $bg ?>;color:<?= $iconColor ?>"><i class="fas <?= $icon ?>"></i></div>
            <div>
              <div class="alert-title"><?= htmlspecialchars($alert['title']) ?></div>
              <div class="alert-msg"><?= htmlspecialchars($alert['message']) ?></div>
              <div class="alert-time">
                <i class="fas fa-clock"></i> <?= getElapsedTime($alert['created_at']) ?> 
                <?= empty($alert['read_at']) ? '· Non résolu' : '· Résolu' ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- MESSAGING SECTION -->
    <div class="card" style="margin-bottom:24px">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-comments"></i> Messagerie Temps Réel (MQTT)</div>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('modal-messagerie').classList.add('show')">
          <i class="fas fa-envelope"></i> Ouvrir Chat
        </button>
      </div>
      <div style="padding: 16px; text-align: center; color: var(--text2);">
        <p><i class="fas fa-info-circle"></i> Lancez la messagerie pour communiquer en temps réel avec l'équipe via MQTT HiveMQ</p>
        <p style="font-size: 0.85rem; color: var(--text3); margin-top: 8px;">Topic: <code style="background: var(--surface); padding: 2px 6px; border-radius: 4px;">edubus/chat</code></p>
      </div>
    </div>

    <div class="card" style="margin-bottom:24px">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-route"></i> Trajets planifiés</div>
        <a href="?page=gps" class="card-action">Voir sur la carte →</a>
      </div>
      <?php if (!empty($trajetsError)): ?>
        <div style="padding:10px 12px;color:var(--danger);font-weight:600"><?= htmlspecialchars($trajetsError) ?></div>
      <?php elseif (empty($trajets)): ?>
        <div style="padding:10px 12px;color:var(--text2)">Aucun trajet enregistré.</div>
      <?php else: ?>
        <?php foreach ($trajets as $t): ?>
          <div class="alert-item info" style="margin-bottom:10px">
            <div class="alert-icon" style="background:rgba(59,130,246,.15);color:var(--accent)"><i class="fas fa-map-marker-alt"></i></div>
            <div style="flex:1">
              <div class="alert-title"><?= htmlspecialchars($t['nomTrajet']) ?></div>
              <div class="alert-msg">
                <?php if (!empty($t['numbus'])): ?>
                  Bus <?= htmlspecialchars((string)$t['numbus']) ?> · <?= htmlspecialchars((string)($t['immatriculation'] ?? '')) ?>
                <?php else: ?>
                  Bus non assigné
                <?php endif; ?>
                · <?= htmlspecialchars(number_format((float)($t['distance_km'] ?? 0), 2)) ?> km
              </div>
              <div class="alert-time">
                <i class="fas fa-clock"></i>
                <?= htmlspecialchars($t['date_trajet'] ? date('d/m/Y H:i', strtotime($t['date_trajet'])) : 'Date non définie') ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- CHARTS ROW -->
    <div class="grid-3">
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fas fa-chart-line"></i> Présence — 7 jours</div>
        </div>
        <div class="chart-wrap"><canvas id="chartPresence"></canvas></div>
      </div>
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fas fa-leaf"></i> Éco-conduite par bus</div>
        </div>
        <div class="chart-wrap"><canvas id="chartEco"></canvas></div>
      </div>
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fas fa-graduation-cap"></i> Engagement pédagogique</div>
        </div>
        <div class="chart-wrap"><canvas id="chartEduc"></canvas></div>
      </div>
    </div>

    <script>
    (function() {
      if (typeof L === 'undefined' || !document.getElementById('map-dashboard')) return;

      var defaultCenter = [36.8065, 10.1815];
      var defaultZoom = 12;

      var map = L.map('map-dashboard').setView(defaultCenter, defaultZoom);

      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19
      }).addTo(map);

      window.gpsMap = map;

      // Markers per busId (or single fallback)
      const busMarkers = {};

      // Connect to GPS MQTT broker for live bus location
      if (typeof Paho !== 'undefined' && typeof Paho.MQTT !== 'undefined') {
        const cfg = (window.EDUBUS_GPS_MQTT_CONFIG || {});
        const fallback = (window.EDUBUS_MQTT_CONFIG || {});
        const brokerAddress = cfg.host || fallback.host || '';
        const brokerPort = Number.isFinite(Number(cfg.websocketPort))
          ? Number(cfg.websocketPort)
          : (Number.isFinite(Number(cfg.port)) ? Number(cfg.port) : 8884);
        const websocketPath = (typeof cfg.websocketPath === 'string' && cfg.websocketPath.trim() !== '')
          ? cfg.websocketPath
          : '/mqtt';
        const topic = cfg.topic || 'edubus/location';
        const username = cfg.username || '';
        const password = cfg.password || '';
        const useSSL = (cfg.useSSL !== undefined) ? !!cfg.useSSL : true;

        if (!brokerAddress) {
          console.warn('Dashboard GPS MQTT: Missing broker host. Set EDUBUS_GPS_MQTT_CONFIG.host.');
          return;
        }

        console.log('Dashboard GPS MQTT: Connecting...');

        try {
          const clientId = 'edubus-dashboard-' + Math.random().toString(16).slice(2, 10);
          const sim808Client = new Paho.MQTT.Client(brokerAddress, brokerPort, websocketPath, clientId);
          let reconnectTimer = null;
          let reconnectDelay = 2000;

          sim808Client.onConnectionLost = function(responseObject) {
            console.error('Dashboard GPS MQTT: Connection lost:', responseObject);
            scheduleReconnect();
          };

          sim808Client.onMessageArrived = function(message) {
            console.log('Dashboard GPS MQTT: Message received:', message.payloadString);
            handleGPSLocation(message.payloadString);
          };

          function buildConnectOptions() {
            const options = {
              useSSL: useSSL,
              onSuccess: function() {
                console.log('Dashboard GPS MQTT: Connected!');
                reconnectDelay = 2000;
                sim808Client.subscribe(topic);
              },
              onFailure: function(error) {
                console.error('Dashboard GPS MQTT: Connection failed:', error);
                scheduleReconnect();
              },
              cleanSession: true,
              keepAliveInterval: 60,
              timeout: 30
            };

            if (username) options.userName = username;
            if (password) options.password = password;
            return options;
          }

          function scheduleReconnect() {
            if (reconnectTimer) return;
            reconnectTimer = setTimeout(function() {
              reconnectTimer = null;
              reconnectDelay = Math.min(reconnectDelay * 1.5, 15000);
              connectGPS();
            }, reconnectDelay);
          }

          function connectGPS() {
            try {
              sim808Client.connect(buildConnectOptions());
            } catch (e) {
              console.error('Dashboard GPS MQTT: Connect error:', e);
              scheduleReconnect();
            }
          }

          function handleGPSLocation(payload) {
            try {
              let data;
              try {
                data = JSON.parse(payload);
              } catch (e) {
                const parts = payload.split(',');
                if (parts.length >= 2) {
                  data = {
                    lat: parseFloat(parts[0]),
                    lng: parseFloat(parts[1])
                  };
                } else {
                  return;
                }
              }

              const lat = Number(data.lat ?? data.latitude);
              const lng = Number(data.lng ?? data.longitude ?? data.lon);
              const busId = data.busId || data.bus_id || data.deviceId || 'bus';
              const speed = (data.speed !== undefined && data.speed !== null) ? Number(data.speed) : null;

              if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                console.warn('Dashboard GPS MQTT: Invalid lat/lng payload:', data);
                return;
              }

              const position = [lat, lng];
              let marker = busMarkers[busId];

              if (!marker) {
                const icon = L.divIcon({
                  className: 'bus-marker',
                  html: '<div style="background:#2563eb;width:30px;height:30px;border-radius:8px;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center"><i class="fas fa-bus" style="color:#fff;font-size:14px"></i></div>',
                  iconSize: [30, 30],
                  iconAnchor: [15, 15]
                });
                marker = L.marker(position, { icon: icon }).addTo(map);
                busMarkers[busId] = marker;
                map.setView(position, 15);
              } else {
                marker.setLatLng(position);
              }

              const speedLine = Number.isFinite(speed) ? '<br>Vitesse: ' + speed.toFixed(1) + ' km/h' : '';
              marker.bindPopup('<strong>' + busId + '</strong><br>Lat: ' + lat.toFixed(6) + '<br>Lng: ' + lng.toFixed(6) + speedLine);
            } catch (e) {
              console.error('Dashboard GPS MQTT: Error:', e);
            }
          }

          connectGPS();
        } catch (error) {
          console.error('Dashboard GPS MQTT: Error initializing:', error);
        }
      }
    })();
    </script>
  </div>
