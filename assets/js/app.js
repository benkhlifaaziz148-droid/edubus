// main application script for EduBus Admin
// script moved from original dashboard.html

// ─── DATA ───
// ─── NAVIGATION (simple reload) ───
function showPage(page) {
  // link helper used by some inline elements (cards, topbar)
  window.location.href = '?page=' + page;
}

function renderPage(page) {
  if (page === 'eco') renderEco();
  if (page === 'education') renderEducation();
}

function colorFor(i) {
  const colors = ['#3b82f6', '#06b6d4', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#84cc16', '#f97316', '#14b8a6'];
  return colors[i % colors.length];
}

function scoreColor(s) { return s>=85?'var(--success)':s>=70?'var(--warning)':'var(--danger)'; }


// ─── EDUCATION ───
function renderEducation() {
  const wrap = document.getElementById('top-eleves');
  if(!wrap) return;
  
  const topEleves = window.topEleves || [];
  if(topEleves.length === 0) {
    wrap.innerHTML = `<div style="padding:20px;text-align:center;color:var(--text2);">
      <i class="fas fa-users" style="font-size:2rem; margin-bottom:10px; opacity:0.5;"></i>
      <div style="font-weight:600;">Aucune donnée de quiz disponible</div>
    </div>`;
  } else {
    wrap.innerHTML = topEleves.map((eleve, i) => {
      const score = Math.round(parseFloat(eleve.avg_score_pct));
      const rankIcon = i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉' : `${i+1}`;
      
      return `<div class="eco-driver" style="margin-bottom:12px;">
        <div class="eco-rank" style="font-size:1.2rem;">${rankIcon}</div>
        <div class="eco-info">
          <div class="eco-name" style="font-size:0.95rem;">
            ${EB.esc(eleve.prenomeleve)} ${EB.esc(eleve.nomeleve)} 
            <span style="font-size:0.75rem;color:var(--text3);">${EB.esc(eleve.classe || '—')}</span>
          </div>
          <div style="font-size:0.78rem;color:var(--text2);">
            ${eleve.quiz_completes} quiz complétés · ${Math.round(eleve.temps_min || 0)} min de lecture
          </div>
        </div>
        <div class="eco-score-val" style="color:${score >= 85 ? 'var(--success)' : score >= 70 ? 'var(--warning)' : 'var(--danger)'}">
          ${score}%
        </div>
      </div>`;
    }).join('');
  }
  
  // Update the "Engagement par classe" chart
  const classData = window.educationClassData || [];
  if (classData.length > 0) {
    const labels = classData.map(c => c.classe);
    const engagementData = classData.map(c => Math.round((c.engaged_students / (c.total_students || 1)) * 100));
    const scoreData = classData.map(c => parseFloat(c.avg_score_5) || 0);
    
    mkChart('chartClasse','bar',labels,[
      {label:'Taux d\'engagement (%)',data:engagementData,backgroundColor:'rgba(139,92,246,.6)',borderColor:'#8b5cf6',borderWidth:2,borderRadius:8},
      {label:'Score quiz moyen (/5)',data:scoreData,backgroundColor:'rgba(6,182,212,.6)',borderColor:'#06b6d4',borderWidth:2,borderRadius:8},
    ]);
  }
}

// ─── ECO ───
function renderEco() {
  const filter = document.getElementById('eco-date-filter');
  if (!filter) return;
  const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  const today = filter.dataset.today;
  let timer = null;

  async function load() {
    const wrap = document.getElementById('eco-gps-table-wrap');
    let json;
    try {
      json = await (await fetch('api/eco-gps.php?date=' + encodeURIComponent(filter.value))).json();
      if (!json.success) throw new Error(json.message);
    } catch (e) {
      wrap.innerHTML = '<div style="padding:20px;text-align:center;color:var(--danger)">Impossible de charger les données.</div>';
      return;
    }
    const measured = json.report.filter(r => r.score !== null);
    const speeds = json.data.filter(r => r.vitesse !== null);
    set('eco-speed-current', speeds.length ? Number(speeds[0].vitesse).toFixed(1) : '—');
    set('eco-speed-min', measured.length ? Math.min(...measured.map(r => r.vitesse_min)).toFixed(1) : '—');
    set('eco-speed-max', measured.length ? Math.max(...measured.map(r => r.vitesse_max)).toFixed(1) : '—');
    const score = document.getElementById('eco-score-overall');
    score.textContent = json.average === null ? '—' : json.average;
    score.style.color = json.average === null ? 'var(--text3)' : scoreColor(json.average);

    document.getElementById('eco-ranking').innerHTML = [...json.report].sort((a, b) => (b.score ?? -1) - (a.score ?? -1)).map((b, i) => `<div class="eco-driver">
      <div class="eco-rank">${b.score === null ? '–' : i + 1}</div>
      <div class="eco-info">
        <div class="eco-name">${EB.esc(b.chauffeur || 'Sans chauffeur')} <span style="font-size:.75rem;color:var(--text3)">Bus ${EB.esc(b.numbus)}</span></div>
        ${b.score === null ? '<div style="font-size:.78rem;color:var(--text3)">Pas de donnée de vitesse ce jour</div>' : `
        <div class="progress-bar" style="margin-top:4px"><div class="progress-fill" style="width:${b.score}%;background:${scoreColor(b.score)}"></div></div>
        <div style="font-size:.75rem;color:var(--text2);margin-top:4px">${b.exces} excès · ${b.accelerations} accélération(s) et ${b.freinages} freinage(s) brusque(s) · ${b.distance_km} km</div>`}
      </div>
      <div class="eco-score-val" style="color:${b.score === null ? 'var(--text3)' : scoreColor(b.score)}">${b.score ?? '—'}</div>
    </div>`).join('') || '<div style="padding:16px;color:var(--text2)">Aucun bus enregistré.</div>';

    // Une courbe par bus : mélanger plusieurs bus donnerait de fausses variations de vitesse.
    const chrono = [...speeds].reverse();
    const step = Math.max(1, Math.ceil(chrono.length / 120));
    const points = chrono.filter((_, i) => i % step === 0);
    const ids = [...new Set(points.map(p => p.numbus))];
    mkChart('chartDriving', 'line', points.map(p => p.dateHeure.slice(11, 19)), ids.map((n, i) => ({
      label: n === null ? 'Bus inconnu' : 'Bus ' + n, data: points.map(p => p.numbus === n ? Number(p.vitesse) : null),
      borderColor: colorFor(i), backgroundColor: colorFor(i), spanGaps: true, tension: .3, pointRadius: 2
    })));

    wrap.innerHTML = json.data.length ? `<div class="table-wrap" style="max-height:420px;overflow:auto"><table>
      <thead><tr><th>Heure</th><th>Bus</th><th>Latitude</th><th>Longitude</th><th>Vitesse</th></tr></thead>
      <tbody>${json.data.map(r => `<tr><td>${EB.esc(r.dateHeure)}</td><td>${r.numbus === null ? '—' : 'Bus ' + EB.esc(r.numbus)}</td>
        <td style="font-family:monospace">${Number(r.latitude).toFixed(6)}</td><td style="font-family:monospace">${Number(r.longitude).toFixed(6)}</td>
        <td>${r.vitesse === null ? '—' : `<span class="badge ${Number(r.vitesse) > 80 ? 'red' : 'blue'}">${EB.esc(r.vitesse)} km/h</span>`}</td></tr>`).join('')}</tbody></table></div>`
      : '<div style="padding:24px;text-align:center;color:var(--text2);font-weight:600">Aucune donnée GPS pour cette date</div>';
  }

  filter.addEventListener('change', load);
  load();
  EB.mqtt(window.EDUBUS_GPS_MQTT_CONFIG, 'eco', {
    async onMessage(payload) {
      const p = EB.parseGps(payload);
      if (!p) return;
      await EB.saveGps(p);
      if (filter.value === today && !timer) timer = setTimeout(() => { timer = null; load(); }, 3000);
    }
  });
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

// ─── INIT ───
window.addEventListener('DOMContentLoaded', () => {
  // Graphiques préparés par le serveur : { idCanvas: {type, labels, datasets, opts} }
  Object.entries(window.EB_CHARTS || {}).forEach(([id, c]) => mkChart(id, c.type, c.labels, c.datasets, c.opts || {}));
  renderPage(new URLSearchParams(window.location.search).get('page') || 'dashboard');
  EB.listenAlerts();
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
