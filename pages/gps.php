<?php
// GPS page - Leaflet map
?>
<div class="content<?= (isset($currentPage) && $currentPage==='gps') ? ' active' : '' ?>" id="page-gps">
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
    $latestTrajet = null;
    if (isset($pdo)) {
        try {
            $stmt = $pdo->query("SELECT * FROM trajet ORDER BY created_at DESC, idTrajet DESC LIMIT 1");
            $latestTrajet = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Failed loading latest trajet: ' . $e->getMessage());
        }
    }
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
      <div><div class="section-title">Carte GPS Temps Réel</div><div class="section-subtitle">Position de tous les bus et historique des trajets</div></div>
      <div style="display:flex;gap:10px">
        <button class="btn btn-secondary"><i class="fas fa-history"></i> Historique</button>
        <button class="btn btn-secondary" id="traffic-btn" onclick="toggleTraffic()"><i class="fas fa-traffic-light"></i> Trafic en direct</button>
        <button class="btn btn-primary" onclick="document.getElementById('modal-plan-trajet').classList.add('show')"><i class="fas fa-route"></i> Planifier Trajet</button>
      </div>
    </div>
    <div class="mini-stats">
      <div class="mini-stat"><div class="mini-stat-val" style="color:var(--success)">8</div><div class="mini-stat-label">Bus en route</div></div>
      <div class="mini-stat"><div class="mini-stat-val" style="color:var(--warning)">1</div><div class="mini-stat-label">En retard</div></div>
      <div class="mini-stat"><div class="mini-stat-val" style="color:var(--danger)">1</div><div class="mini-stat-label">Alerte active</div></div>
    </div>
    <div class="card" style="margin-bottom:20px;overflow:hidden;position:relative">
      <div id="map-dashboard" style="height:520px;width:100%;border-radius:12px;"></div>
      <div class="map-legend" style="position:absolute;bottom:24px;left:12px;z-index:1000;background:var(--surface);padding:10px 14px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.15);font-size:.8rem">
        <div style="font-weight:700;margin-bottom:8px">Légende</div>
        <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><span style="width:10px;height:10px;border-radius:50%;background:#22c55e"></span> En route</div>
        <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><span style="width:10px;height:10px;border-radius:50%;background:#eab308"></span> En retard</div>
        <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><span style="width:10px;height:10px;border-radius:50%;background:#ef4444"></span> Alerte</div>
        <div class="legend-item" style="display:flex;align-items:center;gap:6px;margin:4px 0"><i class="fas fa-school" style="color:var(--accent)"></i> École</div>
      </div>
    </div>
    <!-- Bus list detail -->
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="fas fa-list"></i> Détail des Bus</div></div>
      <div id="bus-list-gps"></div>
    </div>
  </div>

<script>
(function() {
  function initGpsMap() {
    if (!document.getElementById('map-dashboard')) return;

  // Centre par défaut (Tunisie - ajuster selon votre ville)
  var defaultCenter = [36.8065, 10.1815];
  var defaultZoom = 12;

  var map = L.map('map-dashboard').setView(defaultCenter, defaultZoom);

  // Tuiles OpenStreetMap
  var baseMap = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19
  }).addTo(map);

  // Couche Trafic LIVE (Google Traffic Layer pour demonstatration educative)
  var trafficLayer = L.tileLayer('https://mt1.google.com/vt?lyrs=m@221097413,traffic&x={x}&y={y}&z={z}', {
    attribution: 'Map data &copy; Google Traffic',
    maxZoom: 19,
    opacity: 1
  });

  window.toggleTraffic = function() {
    var btn = document.getElementById('traffic-btn');
    if (map.hasLayer(trafficLayer)) {
      map.removeLayer(trafficLayer);
      map.addLayer(baseMap);
      btn.classList.remove('btn-primary');
      btn.classList.add('btn-secondary');
    } else {
      map.removeLayer(baseMap);
      map.addLayer(trafficLayer);
      btn.classList.remove('btn-secondary');
      btn.classList.add('btn-primary');
    }
  };


  // Icône personnalisée pour les bus (couleur selon statut)
  function busIcon(color) {
    return L.divIcon({
      className: 'leaflet-bus-marker',
      html: '<div style="background:' + color + ';width:28px;height:28px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center"><i class="fas fa-bus" style="color:#fff;font-size:12px"></i></div>',
      iconSize: [28, 28],
      iconAnchor: [14, 14]
    });
  }





  // Exposer la carte pour usage externe (ex: mise à jour positions)
  window.gpsMap = map;
  
  // Marker for SIM808 GPS
  let sim808Marker = null;
  
  // Connect to SIM808 HiveMQ broker
  (function() {
    if (typeof Paho === 'undefined' || typeof Paho.MQTT === 'undefined') {
      console.error('Paho MQTT library not loaded!');
      return;
    }

    const brokerAddress = 'a05c8e8ddfae4f6a9a1c5e7def46a809.s1.eu.hivemq.cloud';
    const brokerPort = 8884;
    const clientId = 'edubus-gps-' + Math.random().toString(16).slice(2, 10);
    const username = 'hivemq.webclient.1778927949531';
    const password = '<by&k8Ee1mTuS6>j502';
    const topic = 'edubus/location';

    console.log('GPS MQTT: Connecting to', brokerAddress + ':' + brokerPort, 'topic:', topic);

    try {
      const sim808Client = new Paho.MQTT.Client(brokerAddress, brokerPort, '/mqtt', clientId);
      
      sim808Client.onConnectionLost = function(responseObject) {
        console.error('GPS MQTT: Connection lost:', responseObject);
        setTimeout(connectGPS, 3000);
      };

      sim808Client.onMessageArrived = function(message) {
        console.log('GPS MQTT: Message received:', message.payloadString);
        handleGPSLocation(message.payloadString);
      };

      const connectOptions = {
        useSSL: true,
        userName: username,
        password: password,
        onSuccess: function() {
          console.log('GPS MQTT: Connected!');
          sim808Client.subscribe(topic, {
            onSuccess: function() {
              console.log('GPS MQTT: Subscribed to', topic);
            }
          });
        },
        onFailure: function(error) {
          console.error('GPS MQTT: Connection failed:', error);
          setTimeout(connectGPS, 5000);
        },
        cleanSession: true,
        keepAliveInterval: 60,
        timeout: 30
      };

      function connectGPS() {
        sim808Client.connect(connectOptions);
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
              console.error('GPS MQTT: Invalid payload format');
              return;
            }
          }

          const lat = data.lat || data.latitude;
          const lng = data.lng || data.longitude || data.lon;

          if (!lat || !lng || isNaN(lat) || isNaN(lng)) {
            console.error('GPS MQTT: Invalid coordinates');
            return;
          }

          const position = [lat, lng];
          console.log('GPS MQTT: Updating marker to', position);

          if (!sim808Marker) {
            const icon = L.divIcon({
              className: 'sim808-marker',
              html: '<div style="background:#3b82f6;width:32px;height:32px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center"><i class="fas fa-satellite-dish" style="color:#fff;font-size:14px"></i></div>',
              iconSize: [32, 32],
              iconAnchor: [16, 16]
            });
            sim808Marker = L.marker(position, { icon: icon }).addTo(map);
            map.setView(position, 15);
          } else {
            sim808Marker.setLatLng(position);
          }

          sim808Marker.bindPopup('<strong>SIM808 GPS</strong><br>Lat: ' + lat.toFixed(6) + '<br>Lng: ' + lng.toFixed(6)).openPopup();
        } catch (e) {
          console.error('GPS MQTT: Error handling location:', e);
        }
      }

      connectGPS();
    } catch (error) {
      console.error('GPS MQTT: Error initializing client:', error);
    }
  })();
  
  // Variables pour la planification de trajet (A -> ... -> Z)
  window.routePlanning = {
    mode: null, // 'depart', 'arrivee', 'waypoint'
    depart: null,
    arrivee: null,
    waypoints: [],
    routeLine: null,
    departMarker: null,
    arriveeMarker: null,
    waypointMarkers: [],
    fromModal: false
  };

  var savedTrajet = <?php echo json_encode($latestTrajet); ?>;

  function applySavedTrajet(trajet) {
    if (!trajet || !trajet.depart_lat || !trajet.depart_lng || !trajet.arrivee_lat || !trajet.arrivee_lng) {
      return;
    }
    var waypoints = [];
    if (trajet.waypoints_json) {
      try {
        var parsed = JSON.parse(trajet.waypoints_json);
        if (Array.isArray(parsed)) waypoints = parsed;
      } catch (e) {
        waypoints = [];
      }
    }
    window.routePlanning.depart = { lat: parseFloat(trajet.depart_lat), lng: parseFloat(trajet.depart_lng) };
    window.routePlanning.arrivee = { lat: parseFloat(trajet.arrivee_lat), lng: parseFloat(trajet.arrivee_lng) };
    window.routePlanning.waypoints = waypoints.map(function(pt) { return { lat: parseFloat(pt.lat), lng: parseFloat(pt.lng) }; });

    window.routePlanning.departMarker = L.marker(window.routePlanning.depart, {
      icon: L.divIcon({
        className: 'route-marker',
        html: '<div style="background:#22c55e;width:24px;height:24px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center"><i class="fas fa-map-marker-alt" style="color:#fff;font-size:12px"></i></div>',
        iconSize: [24, 24],
        iconAnchor: [12, 12]
      })
    }).addTo(map);

    window.routePlanning.arriveeMarker = L.marker(window.routePlanning.arrivee, {
      icon: L.divIcon({
        className: 'route-marker',
        html: '<div style="background:#ef4444;width:24px;height:24px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center"><i class="fas fa-flag-checkered" style="color:#fff;font-size:12px"></i></div>',
        iconSize: [24, 24],
        iconAnchor: [12, 12]
      })
    }).addTo(map);

    window.routePlanning.waypointMarkers = window.routePlanning.waypoints.map(function(pt, index) {
      var labelChar = String.fromCharCode('B'.charCodeAt(0) + index);
      return L.marker(pt, {
        icon: L.divIcon({
          className: 'route-marker-waypoint',
          html: '<div style="background:#0ea5e9;width:22px;height:22px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;font-size:11px;color:#fff;font-weight:700">'
            + labelChar + '</div>',
          iconSize: [22, 22],
          iconAnchor: [11, 11]
        })
      }).addTo(map);
    });

    var departCoordsEl = document.getElementById('depart-coords');
    if (departCoordsEl) {
      departCoordsEl.value = window.routePlanning.depart.lat.toFixed(6) + ', ' + window.routePlanning.depart.lng.toFixed(6);
      departCoordsEl.style.color = 'var(--success)';
    }
    var arriveeCoordsEl = document.getElementById('arrivee-coords');
    if (arriveeCoordsEl) {
      arriveeCoordsEl.value = window.routePlanning.arrivee.lat.toFixed(6) + ', ' + window.routePlanning.arrivee.lng.toFixed(6);
      arriveeCoordsEl.style.color = 'var(--danger)';
    }
    updateWaypointsList();
    drawRoute();
  }

  function showRoutePickerBanner(text) {
    var banner = document.getElementById('route-picker-banner');
    if (!banner) {
      banner = document.createElement('div');
      banner.id = 'route-picker-banner';
      banner.style.position = 'fixed';
      banner.style.top = '80px';
      banner.style.right = '24px';
      banner.style.zIndex = '3000';
      banner.style.background = 'var(--surface)';
      banner.style.border = '1px solid var(--border)';
      banner.style.borderRadius = '10px';
      banner.style.padding = '10px 12px';
      banner.style.display = 'flex';
      banner.style.alignItems = 'center';
      banner.style.gap = '10px';
      banner.style.boxShadow = '0 8px 24px rgba(0,0,0,.25)';
      var label = document.createElement('div');
      label.id = 'route-picker-label';
      label.style.fontSize = '.8rem';
      label.style.color = 'var(--text2)';
      banner.appendChild(label);
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-secondary btn-sm';
      btn.innerHTML = '<i class="fas fa-times"></i> Annuler';
      btn.addEventListener('click', function() {
        if (window.cancelRoutePlanning) window.cancelRoutePlanning();
      });
      banner.appendChild(btn);
      document.body.appendChild(banner);
    }
    var labelEl = document.getElementById('route-picker-label');
    if (labelEl) {
      labelEl.textContent = text;
    }
    banner.style.display = 'flex';
  }

  function hideRoutePickerBanner() {
    var banner = document.getElementById('route-picker-banner');
    if (banner) {
      banner.style.display = 'none';
    }
  }
  
  // Fonction pour activer le mode sélection de point
  window.startRoutePlanning = function(mode) {
    var modal = document.getElementById('modal-plan-trajet');
    window.routePlanning.fromModal = !!(modal && modal.classList.contains('show'));
    if (modal) modal.classList.remove('show');
    window.routePlanning.mode = mode;
    map.dragging.disable();
    map.doubleClickZoom.disable();
    map.on('click', onMapClickForRoute);
    var instructionEl = document.getElementById('route-instruction');
    var bannerText = '';
    if (instructionEl) {
      if (mode === 'depart') {
        instructionEl.textContent = 'Cliquez sur la carte pour sélectionner le point de départ (A)';
        bannerText = 'Sélection du point de départ (A)';
      } else if (mode === 'arrivee') {
        instructionEl.textContent = 'Cliquez sur la carte pour sélectionner le point d\'arrivée (Z)';
        bannerText = 'Sélection du point d\'arrivée (Z)';
      } else {
        instructionEl.textContent = 'Cliquez sur la carte pour ajouter un point intermédiaire (B, C, ...)';
        bannerText = 'Sélection d\'un point intermédiaire';
      }
      instructionEl.style.color = 'var(--accent)';
    }
    if (!bannerText && mode === 'depart') bannerText = 'Sélection du point de départ (A)';
    if (!bannerText && mode === 'arrivee') bannerText = 'Sélection du point d\'arrivée (Z)';
    if (!bannerText && mode === 'waypoint') bannerText = 'Sélection d\'un point intermédiaire';
    showRoutePickerBanner(bannerText);
  };
  
  // Fonction pour vérifier si le trajet est complet
  function checkRouteComplete() {
    var btn = document.getElementById('save-route-btn');
    if (btn && window.routePlanning && window.routePlanning.depart && window.routePlanning.arrivee) {
      btn.disabled = false;
    } else if (btn) {
      btn.disabled = true;
    }
  }
  
  // Fonction pour désactiver le mode sélection
  window.cancelRoutePlanning = function() {
    window.routePlanning.mode = null;
    map.dragging.enable();
    map.doubleClickZoom.enable();
    map.off('click', onMapClickForRoute);
    hideRoutePickerBanner();
    var modal = document.getElementById('modal-plan-trajet');
    if (modal && window.routePlanning.fromModal) {
      modal.classList.add('show');
    }
    var instructionEl = document.getElementById('route-instruction');
    if (instructionEl) {
      instructionEl.textContent = '';
    }
  };
  
  // Gestionnaire de clic sur la carte pour sélectionner les points
  // Met à jour la liste des points intermédiaires dans le modal
  function updateWaypointsList() {
    var list = document.getElementById('waypoints-list');
    if (!list) return;
    list.innerHTML = '';
    if (!window.routePlanning.waypoints || window.routePlanning.waypoints.length === 0) {
      var li = document.createElement('li');
      li.textContent = 'Aucun point intermédiaire';
      li.style.color = 'var(--text2)';
      list.appendChild(li);
      return;
    }
    window.routePlanning.waypoints.forEach(function(pt, index) {
      var li = document.createElement('li');
      // B, C, D ... pour les points
      var labelChar = String.fromCharCode('B'.charCodeAt(0) + index);
      li.textContent = labelChar + ' : ' + pt.lat.toFixed(5) + ', ' + pt.lng.toFixed(5);
      list.appendChild(li);
    });
  }

  function onMapClickForRoute(e) {
    if (window.routePlanning.mode === 'depart') {
      // Supprimer l'ancien marqueur de départ s'il existe
      if (window.routePlanning.departMarker) {
        map.removeLayer(window.routePlanning.departMarker);
      }
      
      window.routePlanning.depart = e.latlng;
      window.routePlanning.departMarker = L.marker(e.latlng, {
        icon: L.divIcon({
          className: 'route-marker',
          html: '<div style="background:#22c55e;width:24px;height:24px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center"><i class="fas fa-map-marker-alt" style="color:#fff;font-size:12px"></i></div>',
          iconSize: [24, 24],
          iconAnchor: [12, 12]
        })
      }).addTo(map).bindPopup('Point de départ').openPopup();
      
      var departCoordsEl = document.getElementById('depart-coords');
      if (departCoordsEl) {
        departCoordsEl.value = e.latlng.lat.toFixed(6) + ', ' + e.latlng.lng.toFixed(6);
        departCoordsEl.style.color = 'var(--success)';
      }
      window.routePlanning.mode = null;
      map.dragging.enable();
      map.doubleClickZoom.enable();
      map.off('click', onMapClickForRoute);
      hideRoutePickerBanner();
      var modal = document.getElementById('modal-plan-trajet');
      if (modal && window.routePlanning.fromModal) {
        modal.classList.add('show');
      }
      var instructionEl = document.getElementById('route-instruction');
      if (instructionEl) {
        instructionEl.textContent = '';
      }
      
      // Si l'arrivée est déjà définie, dessiner le trajet
      if (window.routePlanning.arrivee) {
        drawRoute();
      }
      
      checkRouteComplete();
      
    } else if (window.routePlanning.mode === 'arrivee') {
      // Supprimer l'ancien marqueur d'arrivée s'il existe
      if (window.routePlanning.arriveeMarker) {
        map.removeLayer(window.routePlanning.arriveeMarker);
      }
      
      window.routePlanning.arrivee = e.latlng;
      window.routePlanning.arriveeMarker = L.marker(e.latlng, {
        icon: L.divIcon({
          className: 'route-marker',
          html: '<div style="background:#ef4444;width:24px;height:24px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center"><i class="fas fa-flag-checkered" style="color:#fff;font-size:12px"></i></div>',
          iconSize: [24, 24],
          iconAnchor: [12, 12]
        })
      }).addTo(map).bindPopup('Point d\'arrivée').openPopup();
      
      var arriveeCoordsEl = document.getElementById('arrivee-coords');
      if (arriveeCoordsEl) {
        arriveeCoordsEl.value = e.latlng.lat.toFixed(6) + ', ' + e.latlng.lng.toFixed(6);
        arriveeCoordsEl.style.color = 'var(--danger)';
      }
      window.routePlanning.mode = null;
      map.dragging.enable();
      map.doubleClickZoom.enable();
      map.off('click', onMapClickForRoute);
      hideRoutePickerBanner();
      var modal1 = document.getElementById('modal-plan-trajet');
      if (modal1 && window.routePlanning.fromModal) {
        modal1.classList.add('show');
      }
      var instructionEl1 = document.getElementById('route-instruction');
      if (instructionEl1) {
        instructionEl1.textContent = '';
      }
      
      // Si le départ est déjà défini, dessiner le trajet
      if (window.routePlanning.depart) {
        drawRoute();
      }
      
      checkRouteComplete();
    } else if (window.routePlanning.mode === 'waypoint') {
      // Ajouter un point intermédiaire
      var pt = e.latlng;
      window.routePlanning.waypoints = window.routePlanning.waypoints || [];
      window.routePlanning.waypointMarkers = window.routePlanning.waypointMarkers || [];

      var index = window.routePlanning.waypoints.length;
      var labelChar = String.fromCharCode('B'.charCodeAt(0) + index);

      var marker = L.marker(pt, {
        icon: L.divIcon({
          className: 'route-marker-waypoint',
          html: '<div style="background:#0ea5e9;width:22px;height:22px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;font-size:11px;color:#fff;font-weight:700">'
            + labelChar + '</div>',
          iconSize: [22, 22],
          iconAnchor: [11, 11]
        })
      }).addTo(map).bindPopup('Point intermédiaire ' + labelChar);

      window.routePlanning.waypoints.push(pt);
      window.routePlanning.waypointMarkers.push(marker);

      updateWaypointsList();

      window.routePlanning.mode = null;
      map.dragging.enable();
      map.doubleClickZoom.enable();
      map.off('click', onMapClickForRoute);
      hideRoutePickerBanner();
      var modal2 = document.getElementById('modal-plan-trajet');
      if (modal2 && window.routePlanning.fromModal) {
        modal2.classList.add('show');
      }
      var instructionEl2 = document.getElementById('route-instruction');
      if (instructionEl2) {
        instructionEl2.textContent = '';
      }

      // Si départ et arrivée existent, redessiner le trajet avec les points intermédiaires
      if (window.routePlanning.depart && window.routePlanning.arrivee) {
        drawRoute();
      }
    }
  }
  
  // Fonction pour dessiner le trajet (optimisée par API de routage OSRM temps reel / trafic)
  function drawRoute() {
    if (!window.routePlanning.depart || !window.routePlanning.arrivee) return;
    
    var waypoints = window.routePlanning.waypoints || [];
    var routePoints = [window.routePlanning.depart].concat(waypoints).concat([window.routePlanning.arrivee]);
    
    // Préparer les coordonnees pour API de Routing (format : lng,lat;lng,lat)
    var coordsString = routePoints.map(function(pt) {
      return pt.lng + ',' + pt.lat;
    }).join(';');
    
    // L'API OSRM (Open Source Routing Machine) renvoie le tracé réel selon la cartographie
    // Note: Pour du trafic strict en temps réel (rouge/orange/vert), l'admin peut utiliser
    // l'API TomTom Traffic ou Mapbox Directions API Traffic ici (requiert une cle API payante)
    // Ici nous utilisons OSRM (gratuit) qui utilise les limites de vitesse par défaut
    var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/' + coordsString + '?overview=full&geometries=geojson';
    
    fetch(osrmUrl)
      .then(function(response) { return response.json(); })
      .then(function(data) {
        if (!data.routes || data.routes.length === 0) return;
        
        if (window.routePlanning.routeLine) {
          map.removeLayer(window.routePlanning.routeLine);
          window.routePlanning.routeLine = null;
        }
        
        var route = data.routes[0];
        // Leaflet prend [lat, lng], OSRM donne [lng, lat]
        var latLngs = route.geometry.coordinates.map(function(coord) {
          return [coord[1], coord[0]];
        });

        // Tracé dynamique épousant les routes, couleurs Mapbox fluides
        window.routePlanning.routeLine = L.polyline(latLngs, {
          color: '#3b82f6',
          weight: 6,
          opacity: 0.9,
          lineJoin: 'round'
        }).addTo(map);
        
        var groupLayers = [];
        if (window.routePlanning.departMarker) groupLayers.push(window.routePlanning.departMarker);
        if (window.routePlanning.arriveeMarker) groupLayers.push(window.routePlanning.arriveeMarker);
        (window.routePlanning.waypointMarkers || []).forEach(function(m) { if (m) groupLayers.push(m); });
        if (groupLayers.length > 0) {
          var group = new L.featureGroup(groupLayers);
          map.fitBounds(group.getBounds().pad(0.1));
        }
        
        // Affichage ETA (circulation moyenne / vitesse limite)
        var distanceKm = (route.distance / 1000).toFixed(2);
        var durationMin = Math.round(route.duration / 60);

        var distanceEl = document.getElementById('route-distance-value');
        if (distanceEl) {
          distanceEl.innerHTML = distanceKm + ' km <span style="margin-left:15px;color:var(--text2);background:rgba(59,130,246,0.1);padding:4px 8px;border-radius:6px;border:1px solid rgba(59,130,246,0.2)"><i class="fas fa-clock" style="color:#0ea5e9"></i> ETA: ' + durationMin + ' min (temps optimisé estimé)</span>';
        }
        
        var distContainer = document.getElementById('route-distance');
        if (distContainer) distContainer.style.display = 'block';
      })
      .catch(function(err) {
        console.error('Erreur API Routing OSRM:', err);
      });
  }

  }

  if (typeof L === 'undefined') {
    var leafletCss = document.querySelector('link[data-leaflet]');
    if (!leafletCss) {
      leafletCss = document.createElement('link');
      leafletCss.rel = 'stylesheet';
      leafletCss.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
      leafletCss.setAttribute('data-leaflet', 'true');
      document.head.appendChild(leafletCss);
    }

    var leafletScript = document.querySelector('script[data-leaflet]');
    if (!leafletScript) {
      leafletScript = document.createElement('script');
      leafletScript.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
      leafletScript.setAttribute('data-leaflet', 'true');
      leafletScript.onload = initGpsMap;
      document.head.appendChild(leafletScript);
    } else {
      leafletScript.addEventListener('load', initGpsMap);
    }
  } else {
    initGpsMap();
  }
})();
</script>
