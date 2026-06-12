// main application script for EduBus Admin
// script moved from original dashboard.html

// ─── DATA ───
// php pages may output `window.buses` / `window.students` etc. if available
const buses = window.buses || [];
const students = window.students || [];
const geoZones = [
  {name:'Musée National du Bardo',emoji:'🏛️',radius:200,media:['Audio','Quiz','PDF'],triggers:14,color:'var(--accent3)'},
  {name:'Parc du Belvédère',emoji:'🌳',radius:300,media:['Audio','Vidéo','Quiz'],triggers:8,color:'var(--success)'},
  {name:'Musée des Arts Traditionnels',emoji:'🎨',radius:150,media:['Audio','PDF'],triggers:6,color:'var(--warning)'},
  {name:'Observatoire Astronomique',emoji:'🔭',radius:250,media:['Vidéo','Quiz','PDF'],triggers:11,color:'var(--accent2)'},
];
const alerts = [
  {type:'danger',icon:'fa-child',title:'Enfant détecté après arrêt — Bus 04',msg:'Capteur IR détecte 1 passager dans Bus 04 après arrivée à l\'École Centrale. Chauffeur et administration notifiés immédiatement.',time:'08:17 · Il y a 3 min',resolved:false},
  {type:'danger',icon:'fa-exclamation-triangle',title:'Freinage brusque — Bus 08',msg:'Hassan Tazi a effectué un freinage d\'urgence (décélération >8 m/s²) à l\'intersection Rue de France / Av. Habib Bourguiba.',time:'08:09 · Il y a 11 min',resolved:false},
  {type:'warning',icon:'fa-clock',title:'Retard Bus 03 — +8 minutes',msg:'Karim Belhaj signale un embouteillage sur l\'Av. de Madrid. ETA révisée : 08:45. Parents de 34 élèves notifiés par SMS.',time:'08:05 · Il y a 15 min',resolved:false},
  {type:'warning',icon:'fa-tachometer-alt',title:'Excès de vitesse léger — Bus 05',msg:'Nadia Oumrani a dépassé 50 km/h en zone scolaire (54 km/h). Alerte envoyée au chauffeur via l\'application.',time:'07:58 · Il y a 22 min',resolved:false},
  {type:'warning',icon:'fa-battery-half',title:'Batterie passerelle faible — Bus 06',msg:'La passerelle IoT du Bus 06 indique 15% de batterie. Rechargement recommandé avant le prochain trajet.',time:'07:52 · Il y a 28 min',resolved:false},
  {type:'info',icon:'fa-draw-polygon',title:'Géofence déclenchée — Musée Bardo',msg:'Bus 01 a traversé la zone "Musée National du Bardo". Contenu pédagogique (Audio + Quiz) envoyé aux 38 élèves.',time:'07:45 · Il y a 35 min',resolved:true},
  {type:'success',icon:'fa-check-circle',title:'Bus 02 — Arrivée confirmée',msg:'Fatima Zahra est arrivée à l\'École Centrale. 41/45 élèves badgés. 4 absences déclarées et parents informés.',time:'07:35 · Il y a 45 min',resolved:true},
];

// ─── NAVIGATION (simple reload) ───
function showPage(page) {
  // link helper used by some inline elements (cards, topbar)
  window.location.href = '?page=' + page;
}

function renderPage(page) {
  if(page==='bus'||page==='gps') renderBusTable();
  if(page==='eleves') renderElevesTable();
  if(page==='chauffeurs') renderDrivers();
  if(page==='presence') renderPresence();
  if(page==='eco') renderEco();
  if(page==='education') renderEducation();
  if(page==='geofencing') renderGeo();
  if(page==='alertes') renderAlerts();
  if(page==='stats') renderStats();
}

// ─── STATUS HELPER ───
function statusBadge(s) {
  const m = {active:['green','En route'],late:['yellow','En retard'],alert:['red','Alerte'],maintenance:['blue','Maintenance'],present:['green','Présent'],absent:['red','Absent']};
  const [c,l] = m[s]||['blue',s];
  return `<span class="badge ${c}">${l}</span>`;
}

function scoreColor(s) { return s>=85?'var(--success)':s>=70?'var(--warning)':'var(--danger)'; }

function initials(name) { return name.split(' ').map(w=>w[0]).join('').slice(0,2).toUpperCase(); }

function colorFor(i) {
  const colors=['#3b82f6','#06b6d4','#8b5cf6','#10b981','#f59e0b','#ef4444','#ec4899','#84cc16','#f97316','#14b8a6'];
  return colors[i%colors.length];
}

// ─── BUS TABLE ───
function renderBusTable() {
  // server already renders the table; don't overwrite if data is empty
  if(buses.length === 0) return;
}

// ─── STUDENTS TABLE ───
function renderElevesTable() {
  const wrap = document.getElementById('eleves-table-wrap');
  if(!wrap) return;
  if (wrap.dataset && wrap.dataset.serverRendered === '1') return;
  // if JS data is empty, leave the server‑rendered markup intact
  if(students.length === 0) return;
  wrap.innerHTML = `<div class="table-wrap"><table>
    <thead><tr><th>Élève</th><th>Classe</th><th>Bus</th><th>RFID</th><th>Parent / Contact</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>${students.map((s,i)=>`<tr>
      <td><div style="display:flex;align-items:center">
        <div class="student-avatar" style="background:${colorFor(i)}22;color:${colorFor(i)}">${initials(s.name)}</div>
        <span style="font-weight:600">${s.name}</span></div></td>
      <td><span class="badge purple">${s.class}</span></td>
      <td><span class="badge blue">${s.bus}</span></td>
      <td style="font-family:monospace;font-size:.78rem;color:var(--text2)">${s.rfid}</td>
      <td style="font-size:.82rem">${s.parent}</td>
      <td>${statusBadge(s.status)}</td>
      <td><div style="display:flex;gap:6px">
        <button class="btn btn-secondary btn-sm"><i class="fas fa-eye"></i></button>
        <button class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></button>
        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
      </div></td>
    </tr>`).join('')}</tbody></table></div>`;
}

// ─── DRIVERS ───
function renderDrivers() {
  // server already renders the grid; don't overwrite if data is empty
  if(!window.drivers || window.drivers.length === 0) return;
}

// ─── PRESENCE ───
function renderPresence() {
  const wrap = document.getElementById('presence-table-wrap');
  if(!wrap) return;
  const dateInput = document.getElementById('presence-date');
  if (dateInput && !dateInput.dataset.bound) {
    dateInput.dataset.bound = '1';
    dateInput.addEventListener('change', (e) => {
      const val = e.target.value;
      if (!val) return;
      const params = new URLSearchParams(window.location.search);
      params.set('page', 'presence');
      params.set('date', val);
      window.location.search = params.toString();
    });
  }

  const dailyRows = window.presenceDaily || [];
  if (dailyRows.length > 0) {
    const fmtTime = (iso) => {
      if (!iso) return '—';
      const d = new Date(iso);
      if (Number.isNaN(d.getTime())) return '—';
      return d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    };
    const fmtDate = (ymd) => ymd || (window.presenceDate || '—');

    wrap.innerHTML = `<div class="table-wrap"><table>
      <thead><tr><th>Élève</th><th>Code RFID</th><th>Date</th><th>Heure montée</th><th>Heure descente</th></tr></thead>
      <tbody>${dailyRows.map((r,i)=>{
        const name = r.name || '—';
        return `<tr>
          <td><div style="display:flex;align-items:center">
            <div class="student-avatar" style="background:${colorFor(i)}22;color:${colorFor(i)}">${initials(name)}</div>
            <span style="font-weight:600">${name}</span></div></td>
          <td style="font-family:monospace;font-size:.78rem;color:var(--text2)">${r.coderfid || '—'}</td>
          <td>${fmtDate(r.date)}</td>
          <td style="font-weight:600;color:var(--success)">${fmtTime(r.montee)}</td>
          <td style="color:var(--text2)">${fmtTime(r.descente)}</td>
        </tr>`;
      }).join('')}</tbody></table></div>`;
    return;
  }

  // Display empty state instead of fake data
  wrap.innerHTML = `<div style="padding:24px;text-align:center;color:var(--text2);">
    <i class="fas fa-search" style="font-size:2rem;margin-bottom:12px;opacity:0.5"></i>
    <div style="font-weight:600;font-size:1.1rem">Aucun enregistrement trouvé</div>
    <div style="font-size:0.9rem;margin-top:4px">Il n'y a pas de données de présence pour le ${window.presenceDate || 'cette date'}.</div>
  </div>`;
}

// ─── ECO ───
function renderEco() {
  const wrap = document.getElementById('eco-ranking');
  if(wrap) {
    const sorted = [...buses].sort((a,b)=>b.score-a.score);
    wrap.innerHTML = sorted.map((b,i)=>`<div class="eco-driver">
      <div class="eco-rank">${i===0?'🥇':i===1?'🥈':i===2?'🥉':i+1}</div>
      <div class="eco-info">
        <div class="eco-name">${b.driver} <span style="font-size:.75rem;color:var(--text3)">${b.id}</span></div>
        <div class="progress-bar" style="margin-top:4px"><div class="progress-fill" style="width:${b.score}%;background:${scoreColor(b.score)}"></div></div>
      </div>
      <div class="eco-score-val" style="color:${scoreColor(b.score)}">${b.score}</div>
    </div>`).join('');
  }
  initEcoSpeedTracking();
  const eventsWrap = document.getElementById('eco-events-table');
  if(eventsWrap) {
    const events = [
      {time:'08:09',bus:'Bus 08',driver:'Hassan Tazi',type:'Freinage brusque',value:'-8.2 m/s²',severity:'danger'},
      {time:'07:58',bus:'Bus 05',driver:'Nadia Oumrani',type:'Excès vitesse',value:'54 km/h',severity:'warning'},
      {time:'07:45',bus:'Bus 03',driver:'Karim Belhaj',type:'Accélération brusque',value:'+5.1 m/s²',severity:'warning'},
      {time:'07:30',bus:'Bus 01',driver:'Ali Mansouri',type:'Ralenti prolongé',value:'+12 min',severity:'info'},
      {time:'07:22',bus:'Bus 06',driver:'Omar Fassi',type:'Freinage brusque',value:'-6.8 m/s²',severity:'warning'},
    ];
    eventsWrap.innerHTML = `<div class="table-wrap"><table>
      <thead><tr><th>Heure</th><th>Bus</th><th>Chauffeur</th><th>Événement</th><th>Valeur</th><th>Sévérité</th></tr></thead>
      <tbody>${events.map(e=>`<tr>
        <td style="font-weight:600">${e.time}</td>
        <td><span class="badge blue">${e.bus}</span></td>
        <td>${e.driver}</td>
        <td style="font-size:.85rem">${e.type}</td>
        <td style="font-family:monospace;font-weight:700">${e.value}</td>
        <td>${statusBadge(e.severity==='danger'?'alert':e.severity==='warning'?'late':'active')}</td>
      </tr>`).join('')}</tbody></table></div>`;
  }
}

function initEcoSpeedTracking() {
  if (window.__ecoGpsStarted) return;
  const chartCanvas = document.getElementById('chartDriving');
  if (!chartCanvas || typeof Chart === 'undefined' || typeof Paho === 'undefined' || !Paho.MQTT) {
    return;
  }
  window.__ecoGpsStarted = true;

  const minEl = document.getElementById('eco-speed-min');
  const maxEl = document.getElementById('eco-speed-max');
  const currentEl = document.getElementById('eco-speed-current');

  let minSpeed = 0;
  let maxSpeed = 0;
  let currentSpeed = 0;

  const labels = ['--'];
  const speedPoints = [0];

  if (chartCanvas._chart) chartCanvas._chart.destroy();
  chartCanvas._chart = new Chart(chartCanvas, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Vitesse (km/h)',
          data: speedPoints,
          borderColor: '#f59e0b',
          backgroundColor: 'rgba(245,158,11,.12)',
          fill: true,
          tension: 0.4,
          pointRadius: 3,
          pointBackgroundColor: '#f59e0b'
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#94a3b8', font: { family: 'DM Sans', size: 11 }, boxWidth: 12 } } },
      scales: {
        x: { ticks: { color: '#64748b', font: { family: 'DM Sans', size: 10 } }, grid: { color: 'rgba(36,48,73,.4)' }, border: { display: false } },
        y: { ticks: { color: '#64748b', font: { family: 'DM Sans', size: 10 } }, grid: { color: 'rgba(36,48,73,.4)' }, border: { display: false }, beginAtZero: true }
      }
    }
  });

  function updateStats(speed) {
    currentSpeed = speed;
    if (speed < minSpeed || labels.length === 1) minSpeed = speed;
    if (speed > maxSpeed) maxSpeed = speed;
    if (currentEl) currentEl.textContent = currentSpeed.toFixed(1);
    if (minEl) minEl.textContent = minSpeed.toFixed(1);
    if (maxEl) maxEl.textContent = maxSpeed.toFixed(1);
  }

  function appendPoint(speed, label) {
    labels.push(label);
    speedPoints.push(speed);
    const maxPoints = 30;
    if (labels.length > maxPoints) {
      labels.shift();
      speedPoints.shift();
    }
    chartCanvas._chart.update('none');
  }

  function parsePayload(payload) {
    try {
      return JSON.parse(payload);
    } catch (e) {
      const parts = String(payload).split(',');
      if (parts.length >= 2) {
        return {
          latitude: parseFloat(parts[0]),
          longitude: parseFloat(parts[1]),
          speed: parts.length >= 3 ? parseFloat(parts[2]) : 0
        };
      }
      return null;
    }
  }

  function saveGpsToDb(data) {
    fetch('api/gps.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        latitude: data.latitude ?? data.lat,
        longitude: data.longitude ?? data.lng ?? data.lon,
        speed: data.speed ?? data.vitesse,
        busId: data.busId || data.bus_id || data.deviceId,
        utc: data.utc,
        sent_at: data.sent_at
      })
    }).catch(() => {});
  }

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
    console.warn('Eco GPS MQTT: Missing broker host.');
    return;
  }

  const clientId = 'edubus-eco-' + Math.random().toString(16).slice(2, 10);
  const client = new Paho.MQTT.Client(brokerAddress, brokerPort, websocketPath, clientId);

  client.onConnectionLost = function() {
    setTimeout(connectEco, 3000);
  };

  client.onMessageArrived = function(message) {
    const data = parsePayload(message.payloadString);
    if (!data) return;
    const speed = Number(data.speed ?? data.vitesse ?? 0);
    const safeSpeed = Number.isFinite(speed) ? speed : 0;
    const now = new Date();
    const label = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    updateStats(safeSpeed);
    appendPoint(safeSpeed, label);
    saveGpsToDb(data);
  };

  function connectEco() {
    const options = {
      useSSL: useSSL,
      onSuccess: function() { client.subscribe(topic); },
      onFailure: function() { setTimeout(connectEco, 5000); },
      cleanSession: true,
      keepAliveInterval: 60,
      timeout: 30
    };
    if (username) options.userName = username;
    if (password) options.password = password;
    client.connect(options);
  }

  connectEco();
}

// ─── EDUCATION ───
function renderEducation() {
  const wrap = document.getElementById('top-eleves');
  if(!wrap) return;
  const topStudents = students.map((s,i)=>({...s,score:Math.floor(70+Math.random()*30),quizzes:Math.floor(3+Math.random()*8)})).sort((a,b)=>b.score-a.score);
  wrap.innerHTML = topStudents.map((s,i)=>`<div class="eco-driver">
    <div class="eco-rank">${i+1}</div>
    <div class="eco-info">
      <div class="eco-name">${s.name} <span class="badge purple" style="font-size:.65rem">${s.class}</span></div>
      <div style="font-size:.75rem;color:var(--text2)">${s.quizzes} quiz · Bus ${s.bus}</div>
    </div>
    <div style="text-align:right">
      <div style="font-family:'Syne',sans-serif;font-weight:800;color:${scoreColor(s.score)}">${s.score}%</div>
      <div style="font-size:.68rem;color:var(--text3)">engagement</div>
    </div>
  </div>`).join('');
}

// ─── GEOFENCING ───
function renderGeo() {
  const wrap = document.getElementById('geo-list');
  if(!wrap) return;
  wrap.innerHTML = geoZones.map(z=>`<div class="geo-zone">
    <div class="geo-icon" style="background:${z.color}22;color:${z.color};font-size:1.4rem">${z.emoji}</div>
    <div class="geo-info">
      <div class="geo-name">${z.name}</div>
      <div class="geo-details">
        <span><i class="fas fa-circle-notch"></i> Rayon : ${z.radius}m</span>
        <span><i class="fas fa-bolt"></i> ${z.triggers} déclenchements</span>
      </div>
      <div class="geo-media" style="margin-top:6px">${z.media.map(m=>`<span class="media-tag">${m}</span>`).join('')}</div>
    </div>
    <div style="display:flex;gap:6px">
      <button class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></button>
      <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
    </div>
  </div>`).join('');
}

// ─── ALERTS ───
function renderAlerts() {
  const wrap = document.getElementById('all-alerts');
  if(!wrap) return;
  wrap.innerHTML = alerts.map(a=>`<div class="alert-item ${a.type}" style="${a.resolved?'opacity:.6':''}">
    <div class="alert-icon" style="background:${a.type==='danger'?'rgba(239,68,68,.15)':a.type==='warning'?'rgba(245,158,11,.15)':a.type==='success'?'rgba(16,185,129,.15)':'rgba(59,130,246,.15)'};color:var(--${a.type==='danger'?'danger':a.type==='warning'?'warning':a.type==='success'?'success':'accent'})">
      <i class="fas ${a.icon}"></i></div>
    <div style="flex:1">
      <div class="alert-title">${a.title}</div>
      <div class="alert-msg">${a.msg}</div>
      <div class="alert-time"><i class="fas fa-clock"></i> ${a.time} · ${a.resolved?'<span style="color:var(--success)">Résolu</span>':'<span style="color:var(--danger)">Non résolu</span>'}</div>
    </div>
    ${!a.resolved?`<button class="btn btn-secondary btn-sm"><i class="fas fa-check"></i></button>`:''}
  </div>`).join('');
}

// ─── CHARTS ───
const chartDefaults = {
  responsive:true,maintainAspectRatio:false,
  plugins:{legend:{labels:{color:'#94a3b8',font:{family:'DM Sans',size:11},boxWidth:12}}},
  scales:{
    x:{ticks:{color:'#64748b',font:{family:'DM Sans',size:10}},grid:{color:'rgba(36,48,73,.4)'},border:{display:false}},
    y:{ticks:{color:'#64748b',font:{family:'DM Sans',size:10}},grid:{color:'rgba(36,48,73,.4)'},border:{display:false}}
  }
};

function mkChart(id, type, labels, datasets, opts={}) {
  const c = document.getElementById(id);
  if(!c) return;
  if(c._chart) c._chart.destroy();
  c._chart = new Chart(c, {type, data:{labels, datasets}, options:{...chartDefaults,...opts}});
}

function initCharts() {
  const days = ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'];
  mkChart('chartPresence','line',days,[
    {label:'Présents',data:[318,325,331,308,347,0,0],borderColor:'#10b981',backgroundColor:'rgba(16,185,129,.1)',fill:true,tension:.4,pointRadius:4,pointBackgroundColor:'#10b981'},
    {label:'Absents',data:[29,22,16,39,19,0,0],borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,.05)',fill:true,tension:.4,pointRadius:4,pointBackgroundColor:'#ef4444'},
  ]);
  mkChart('chartEco','bar',buses.slice(0,6).map(b=>b.id),[
    {label:'Score Éco-Conduite',data:buses.slice(0,6).map(b=>b.score),backgroundColor:buses.slice(0,6).map(b=>scoreColor(b.score)+'99'),borderColor:buses.slice(0,6).map(b=>scoreColor(b.score)),borderWidth:2,borderRadius:6},
  ]);
  mkChart('chartEduc','doughnut',['Vidéo','Quiz','Audio','PDF'],[
    {data:[35,28,22,15],backgroundColor:['#3b82f6','#8b5cf6','#06b6d4','#10b981'],borderWidth:0,hoverOffset:8},
  ],{scales:{x:{display:false},y:{display:false}}});
  mkChart('chartDriving','line',['00h','04h','06h','07h','07:30','08h','08:30'],[
    {label:'Freinages brusques',data:[0,0,1,3,5,4,2],borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,.1)',fill:true,tension:.4,pointRadius:3},
    {label:'Accélérations brusques',data:[0,0,0,2,4,3,1],borderColor:'#f59e0b',backgroundColor:'rgba(245,158,11,.08)',fill:true,tension:.4,pointRadius:3},
    {label:'Excès vitesse',data:[0,0,0,1,2,1,1],borderColor:'#8b5cf6',backgroundColor:'rgba(139,92,246,.08)',fill:true,tension:.4,pointRadius:3},
  ]);
  const classes = ['CP','CE1','CE2','CM1','CM2'];
  mkChart('chartClasse','bar',classes,[
    {label:'Taux d\'engagement (%)',data:[72,68,75,71,80],backgroundColor:'rgba(139,92,246,.6)',borderColor:'#8b5cf6',borderWidth:2,borderRadius:8},
    {label:'Score quiz moyen (/5)',data:[3.8,3.5,4.1,3.9,4.4],backgroundColor:'rgba(6,182,212,.6)',borderColor:'#06b6d4',borderWidth:2,borderRadius:8},
  ]);
  const months = ['01/02','03/02','05/02','07/02','10/02','12/02','14/02','17/02','18/02'];
  mkChart('chartStatPresence','line',months,[
    {label:'Taux présence (%)',data:[91,88,93,90,94,89,92,91,94],borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,.1)',fill:true,tension:.4,pointRadius:4,pointBackgroundColor:'#3b82f6'},
  ]);
  mkChart('chartTrajets','bar',days.slice(0,5),[
    {label:'Matin',data:[8,8,10,7,8],backgroundColor:'rgba(59,130,246,.7)',borderRadius:6},
    {label:'Soir',data:[8,8,9,7,8],backgroundColor:'rgba(6,182,212,.7)',borderRadius:6},
  ]);
}

function renderStats() { setTimeout(initCharts,100); }

// ─── INIT ───
window.addEventListener('DOMContentLoaded', ()=>{
  initCharts();

  // determine initial page from query string and render its dynamic content
  const params = new URLSearchParams(window.location.search);
  const p = params.get('page') || 'dashboard';

  // delegate to showPage so initialization and nav highlighting stay in sync
  const item = document.querySelector(`.nav-item[href*="page=${p}"]`);
  // render widgets for current page
  renderPage(p);
  renderBusTable();
});

// Tab interaction
document.querySelectorAll('.tabs').forEach(tabs=>{
  tabs.querySelectorAll('.tab').forEach(tab=>{
    tab.addEventListener('click',()=>{
      tabs.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
      tab.classList.add('active');
    });
  });
});

// Close modal on overlay click
document.querySelectorAll('.overlay').forEach(o=>{
  o.addEventListener('click', e=>{ if(e.target===o) o.classList.remove('show'); });
});

// Simulate real-time GPS update
setInterval(()=>{
  const dots = document.querySelectorAll('.bus-dot.active');
  dots.forEach(d=>{
    const t = parseFloat(d.style.top);
    const l = parseFloat(d.style.left);
    d.style.top = (t + (Math.random()-.5)*0.8)+'%';
    d.style.left = (l + (Math.random()-.3)*0.6)+'%';
  });
}, 3000);

