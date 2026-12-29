// Outils partagés : MQTT avec reconnexion, positions GPS, carte des bus, planification de trajet.
const EB = {
  esc(v) {
    const d = document.createElement('div');
    d.textContent = v === null || v === undefined ? '' : String(v);
    return d.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  },

  mqtt(cfg, prefix, { onMessage, onStatus = () => {} }) {
    if (typeof Paho === 'undefined' || !Paho.MQTT) { onStatus(false, 'Bibliothèque MQTT indisponible'); return; }
    if (!cfg || !cfg.host) { onStatus(false, 'Broker non configuré (config/mqtt.php)'); return; }
    const id = `edubus-${prefix}-${Math.random().toString(16).slice(2, 10)}`;
    const client = new Paho.MQTT.Client(cfg.host, Number(cfg.websocketPort || 8884), cfg.websocketPath || '/mqtt', id);
    let delay = 2000;
    const retry = text => {
      onStatus(false, text);
      setTimeout(connect, delay);
      delay = Math.min(delay * 1.7, 30000);
    };
    function connect() {
      const o = {
        useSSL: cfg.useSSL !== false, cleanSession: true, keepAliveInterval: 60, timeout: 15,
        onSuccess() { delay = 2000; onStatus(true, 'Connecté'); client.subscribe(cfg.topic); },
        onFailure() { retry('Connexion impossible, nouvel essai…'); }
      };
      if (cfg.username) o.userName = cfg.username;
      if (cfg.password) o.password = cfg.password;
      try { client.connect(o); } catch (e) { retry('Connexion impossible, nouvel essai…'); }
    }
    client.onConnectionLost = () => retry('Déconnecté, reconnexion…');
    client.onMessageArrived = m => onMessage(m.payloadString);
    connect();
  },

  parseGps(payload) {
    let d;
    try { d = JSON.parse(payload); } catch (e) {
      const p = String(payload).split(',');
      d = { lat: p[0], lng: p[1], speed: p[2] };
    }
    if (!d || typeof d !== 'object') return null;
    const num = v => (v === null || v === undefined || v === '' ? NaN : Number(v));
    const lat = num(d.latitude ?? d.lat), lng = num(d.longitude ?? d.lng ?? d.lon), speed = num(d.speed ?? d.vitesse);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180 || (!lat && !lng)) return null;
    return { lat, lng, speed: Number.isFinite(speed) ? speed : null, busId: String(d.busId || d.bus_id || d.deviceId || ''), utc: d.utc, sent_at: d.sent_at };
  },

  // Le serveur ignore les doublons : plusieurs onglets peuvent relayer le même message.
  saveGps(p) {
    return fetch('api/gps.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ latitude: p.lat, longitude: p.lng, speed: p.speed, busId: p.busId, utc: p.utc, sent_at: p.sent_at })
    }).catch(() => {});
  },

  // « bus-01 », « BUS_1 » ou une immatriculation -> bus de la base
  findBus(buses, id) {
    const m = String(id).match(/^(?:bus)?[\s_\-#]*0*(\d+)$/i);
    return buses.find(b => b.immatriculation === id) || (m && buses.find(b => Number(b.numbus) === Number(m[1]))) || null;
  },

  map(el) {
    const map = L.map(el).setView([36.8065, 10.1815], 11);
    map.base = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>', maxZoom: 19
    }).addTo(map);
    return map;
  },

  pin(color, inner, size = 26) {
    return L.divIcon({
      className: '', iconSize: [size, size], iconAnchor: [size / 2, size / 2],
      html: `<div style="background:${color};width:${size}px;height:${size}px;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:700">${inner}</div>`
    });
  },

  // Affiche les dernières positions connues puis suit le direct.
  liveBuses(map, buses, onChange = () => {}) {
    const markers = {};
    const place = (key, label, lat, lng, speed, active, when) => {
      const icon = EB.pin(active ? '#16a34a' : '#64748b', '<i class="fas fa-bus"></i>', 30);
      const popup = `<strong>${EB.esc(label)}</strong><br>${speed !== null && speed !== undefined ? 'Vitesse : ' + Number(speed).toFixed(1) + ' km/h<br>' : ''}${EB.esc(when)}`;
      if (markers[key]) markers[key].setLatLng([lat, lng]).setIcon(icon).setPopupContent(popup);
      else markers[key] = L.marker([lat, lng], { icon }).addTo(map).bindPopup(popup);
    };
    const known = buses.filter(b => b.latitude !== null);
    known.forEach(b => place(b.idBus, 'Bus ' + b.numbus, Number(b.latitude), Number(b.longitude), b.vitesse, b.etat === 'actif', 'Dernière position : ' + b.dateHeure));
    if (known.length) map.fitBounds(known.map(b => [b.latitude, b.longitude]), { maxZoom: 14, padding: [40, 40] });
    EB.mqtt(window.EDUBUS_GPS_MQTT_CONFIG, 'gps', {
      onStatus: (ok, text) => onChange({ status: ok, text }),
      onMessage(payload) {
        const p = EB.parseGps(payload);
        if (!p) return;
        // Le broker renvoie le dernier message à chaque connexion : il peut dater de plusieurs jours.
        const fresh = !p.sent_at || Math.abs(Date.now() / 1000 - Number(p.sent_at)) < 600;
        const b = EB.findBus(buses, p.busId);
        if (!fresh) { EB.saveGps(p); return; }
        const first = !markers[b ? b.idBus : p.busId];
        place(b ? b.idBus : p.busId, b ? 'Bus ' + b.numbus : (p.busId || 'Bus inconnu'), p.lat, p.lng, p.speed, true, 'En direct');
        if (first) map.setView([p.lat, p.lng], 14);
        if (b) Object.assign(b, { latitude: p.lat, longitude: p.lng, vitesse: p.speed, etat: 'actif', dateHeure: 'En direct' });
        EB.saveGps(p);
        onChange({ bus: b });
      }
    });
    return { focus(id) { const m = markers[id]; if (m) { map.setView(m.getLatLng(), 16); m.openPopup(); } } };
  },

  km(a, b) {
    const r = x => x * Math.PI / 180;
    const h = Math.sin(r(b.lat - a.lat) / 2) ** 2 + Math.cos(r(a.lat)) * Math.cos(r(b.lat)) * Math.sin(r(b.lng - a.lng) / 2) ** 2;
    return 12742 * Math.asin(Math.sqrt(h));
  },

  // Planification A -> B, C… -> Z avec la fenêtre « modal-plan-trajet ».
  routePlanner(map, trajet) {
    const $ = id => document.getElementById(id);
    const modal = $('modal-plan-trajet');
    const layer = L.layerGroup().addTo(map);
    const route = window.routePlanning = { depart: null, arrivee: null, waypoints: [], distance: 0 };
    let mode = null, request = 0;
    const labels = { depart: 'le point de départ (A)', arrivee: "le point d'arrivée (Z)", waypoint: 'un point intermédiaire' };
    const fmt = p => `${p.lat.toFixed(6)}, ${p.lng.toFixed(6)}`;

    const banner = document.createElement('div');
    banner.style.cssText = 'display:none;position:fixed;top:80px;right:24px;z-index:3000;background:var(--surface);border:1px solid var(--accent);border-radius:10px;padding:10px 12px;align-items:center;gap:10px;box-shadow:0 8px 24px rgba(0,0,0,.35);font-size:.85rem';
    banner.innerHTML = '<span></span><button type="button" class="btn btn-secondary btn-sm">Annuler</button>';
    banner.querySelector('button').onclick = () => stop();
    document.body.appendChild(banner);

    function draw() {
      layer.clearLayers();
      if ($('depart-coords')) {
        $('depart-coords').value = route.depart ? fmt(route.depart) : 'Non sélectionné';
        $('arrivee-coords').value = route.arrivee ? fmt(route.arrivee) : 'Non sélectionné';
        $('save-route-btn').disabled = !(route.depart && route.arrivee);
        const list = $('waypoints-list');
        list.innerHTML = route.waypoints.length ? '' : '<li>Aucun point intermédiaire</li>';
        route.waypoints.forEach((p, i) => {
          const li = document.createElement('li');
          li.style.cssText = 'display:flex;align-items:center;gap:8px;margin-bottom:4px';
          li.append(`${String.fromCharCode(66 + i)} : ${fmt(p)}`);
          const rm = document.createElement('button');
          rm.type = 'button'; rm.className = 'btn btn-secondary btn-sm'; rm.title = 'Retirer ce point';
          rm.innerHTML = '<i class="fas fa-times"></i>';
          rm.onclick = () => { route.waypoints.splice(i, 1); draw(); };
          li.append(rm);
          list.append(li);
        });
      }
      if (route.depart) L.marker(route.depart, { icon: EB.pin('#16a34a', 'A') }).addTo(layer).bindPopup('Départ');
      route.waypoints.forEach((p, i) => L.marker(p, { icon: EB.pin('#0ea5e9', String.fromCharCode(66 + i)) }).addTo(layer));
      if (route.arrivee) L.marker(route.arrivee, { icon: EB.pin('#ef4444', 'Z') }).addTo(layer).bindPopup('Arrivée');
      if (!route.depart || !route.arrivee) { if ($('route-distance')) $('route-distance').style.display = 'none'; return; }

      const pts = [route.depart, ...route.waypoints, route.arrivee];
      const show = (km, text) => {
        route.distance = km;
        if ($('route-distance')) { $('route-distance').style.display = 'block'; $('route-distance-value').textContent = text; }
      };
      map.fitBounds(pts, { padding: [40, 40] });
      const mine = ++request;
      // À vol d'oiseau tout de suite, puis par la route si le service répond.
      const direct = pts.slice(1).reduce((s, p, i) => s + EB.km(pts[i], p), 0);
      show(direct, `${direct.toFixed(2)} km à vol d'oiseau`);
      const line = L.polyline(pts, { color: '#3b82f6', weight: 4, dashArray: '8 8' }).addTo(layer);
      fetch(`https://router.project-osrm.org/route/v1/driving/${pts.map(p => p.lng + ',' + p.lat).join(';')}?overview=full&geometries=geojson`)
        .then(r => r.json()).then(d => {
          if (mine !== request || !d.routes || !d.routes[0]) return;
          const r = d.routes[0];
          line.setLatLngs(r.geometry.coordinates.map(c => [c[1], c[0]])).setStyle({ dashArray: null, weight: 6 });
          show(r.distance / 1000, `${(r.distance / 1000).toFixed(2)} km · environ ${Math.round(r.duration / 60)} min`);
        }).catch(() => {});
    }
    function stop() {
      mode = null;
      banner.style.display = 'none';
      map.getContainer().style.cursor = '';
      if (modal) modal.classList.add('show');
    }
    map.on('click', e => {
      if (!mode) return;
      const p = { lat: e.latlng.lat, lng: e.latlng.lng };
      if (mode === 'waypoint') route.waypoints.push(p); else route[mode] = p;
      draw();
      stop();
    });
    window.startRoutePlanning = m => {
      mode = m;
      if (modal) modal.classList.remove('show');
      banner.querySelector('span').textContent = 'Cliquez sur la carte pour choisir ' + labels[m];
      banner.style.display = 'flex';
      map.getContainer().style.cursor = 'crosshair';
      map.getContainer().scrollIntoView({ block: 'center' });
    };
    window.clearRoute = () => { route.depart = route.arrivee = null; route.waypoints = []; route.distance = 0; draw(); };
    if (trajet && trajet.depart_lat !== null && trajet.arrivee_lat !== null) {
      route.depart = { lat: Number(trajet.depart_lat), lng: Number(trajet.depart_lng) };
      route.arrivee = { lat: Number(trajet.arrivee_lat), lng: Number(trajet.arrivee_lng) };
      try { route.waypoints = JSON.parse(trajet.waypoints_json || '[]').map(p => ({ lat: Number(p.lat), lng: Number(p.lng) })); } catch (e) { /* trajet ancien sans points */ }
    }
    draw();
  },

  alertText(payload) {
    let d;
    try { d = JSON.parse(payload); } catch (e) { d = { message: payload }; }
    if (!d || typeof d !== 'object') d = { message: String(payload) };
    return {
      message: d.status === 'drowsy' ? `Somnolence détectée — yeux fermés pendant ${d.eyes_closed_time || '?'} s` : (d.message || d.alert || d.text || 'Alerte conducteur'),
      timestamp: d.timestamp || new Date().toISOString()
    };
  },

  // Écoute les alertes conducteur sur toutes les pages, les enregistre et prévient la page courante.
  listenAlerts() {
    EB.mqtt(window.EDUBUS_ALERT_MQTT_CONFIG, 'alert', {
      onStatus: (ok, text) => {
        const el = document.getElementById('mqtt-alert-status');
        if (el) { el.textContent = text; el.style.color = ok ? 'var(--success)' : 'var(--danger)'; }
      },
      async onMessage(payload) {
        const a = EB.alertText(payload);
        const f = new FormData();
        Object.entries({ action: 'save_alert', title: 'Alerte conducteur', message: a.message, level: 'critical', source: 'driver/alert', created_at: a.timestamp }).forEach(([k, v]) => f.append(k, v));
        let fresh = true;
        try { fresh = !(await (await fetch('api/alerts.php', { method: 'POST', body: f })).json()).duplicate; } catch (e) { /* affichée même si l'enregistrement échoue */ }
        document.dispatchEvent(new CustomEvent('edubus:alert', { detail: a }));
        if (!fresh) return;
        const link = document.querySelector('.nav-item[href*="page=alertes"]');
        let badge = link && link.querySelector('.nav-badge');
        if (link && !badge) { badge = document.createElement('span'); badge.className = 'nav-badge'; badge.textContent = '0'; link.appendChild(badge); }
        if (badge) badge.textContent = (parseInt(badge.textContent, 10) || 0) + 1;
        const t = document.createElement('a');
        t.href = '?page=alertes';
        t.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:4000;background:var(--danger);color:#fff;padding:14px 18px;border-radius:10px;font-weight:600;text-decoration:none;box-shadow:0 8px 24px rgba(0,0,0,.4)';
        t.textContent = a.message;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 10000);
      }
    });
  }
};
