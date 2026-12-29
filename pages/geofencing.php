<div class="content active" id="page-geofencing">
  <div class="section-header">
    <div><div class="section-title">Géofencing Éducatif</div><div class="section-subtitle"><span id="geo-count">0</span> zones surveillées</div></div>
    <button class="btn btn-primary" onclick="openMonumentModal()"><i class="fas fa-plus"></i> Nouvelle Zone</button>
  </div>
  <div class="grid-2">
    <div>
      <div class="card" style="margin-bottom:20px">
        <div class="card-header"><div class="card-title"><i class="fas fa-satellite-dish"></i> Simulateur GPS</div></div>
        <p style="margin-bottom:14px;color:var(--text2);font-size:.875rem">Cliquez sur la carte ou saisissez des coordonnées proches d'un monument : le cours PDF et le quiz sont générés comme si le bus y passait.</p>
        <form id="form-simulation-gps">
          <div class="form-row">
            <div class="form-group"><label class="form-label" for="sim-lat">Latitude</label><input id="sim-lat" inputmode="decimal" placeholder="ex : 36.8524" class="form-control" required></div>
            <div class="form-group"><label class="form-label" for="sim-lon">Longitude</label><input id="sim-lon" inputmode="decimal" placeholder="ex : 10.3233" class="form-control" required></div>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <label style="font-size:.85rem;color:var(--text2);cursor:pointer"><input type="checkbox" id="sim-force"> Régénérer même si le cours existe</label>
            <button class="btn btn-primary" id="btn-simuler"><i class="fas fa-paper-plane"></i> Simuler</button>
          </div>
        </form>
        <div id="sim-msg" role="status" style="margin-top:14px;font-size:.9rem;font-weight:600"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="fas fa-map"></i> Carte des zones</div></div>
      <div id="geo-map" style="height:380px;border-radius:12px"></div>
    </div>
  </div>
  <div class="card" style="margin-top:20px">
    <input class="form-control" id="geo-search" placeholder="Rechercher un monument ou un gouvernorat..." style="max-width:340px;margin-bottom:14px" aria-label="Rechercher">
    <div class="table-wrap" style="max-height:520px;overflow:auto"><table>
      <thead><tr><th>Monument</th><th>Gouvernorat</th><th>Coordonnées</th><th>Rayon</th><th>Cours</th><th>Actions</th></tr></thead>
      <tbody id="geo-list"></tbody>
    </table></div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const $ = id => document.getElementById(id);
  const map = EB.map('geo-map'), layer = L.layerGroup().addTo(map);
  let monuments = [], fitted = false, simMarker = null;

  async function post(url, data) {
    const f = new FormData();
    Object.entries(data).forEach(([k, v]) => f.append(k, v));
    return (await fetch(url, { method: 'POST', body: f })).json();
  }
  async function load() {
    const d = await post('handlers/monuments-handler.php', { action: 'get_monuments' });
    if (!d.success) return;
    monuments = d.monuments;
    $('geo-count').textContent = monuments.length;
    layer.clearLayers();
    monuments.forEach(m => {
      const color = Number(m.cours_genere) ? '#10b981' : '#8b5cf6';
      L.circle([m.latitude, m.longitude], { radius: m.rayon_detection_km * 1000, color, weight: 2, fillOpacity: .15 }).addTo(layer);
      L.circleMarker([m.latitude, m.longitude], { radius: 5, color, fillOpacity: 1 }).addTo(layer).bindPopup(`<strong>${EB.esc(m.nom)}</strong><br>${EB.esc(m.gouvernorat || '')}`);
    });
    if (monuments.length && !fitted) { map.fitBounds(monuments.map(m => [m.latitude, m.longitude]), { padding: [20, 20] }); fitted = true; }
    render();
  }
  function render() {
    const q = $('geo-search').value.toLowerCase();
    $('geo-list').innerHTML = monuments.filter(m => (m.nom + ' ' + (m.gouvernorat || '')).toLowerCase().includes(q)).map(m => `<tr data-id="${m.id}">
      <td style="font-weight:600">${EB.esc(m.nom)}</td><td>${EB.esc(m.gouvernorat || '—')}</td>
      <td style="font-family:monospace;font-size:.8rem">${Number(m.latitude).toFixed(4)}, ${Number(m.longitude).toFixed(4)}</td><td>${Number(m.rayon_detection_km)} km</td>
      <td><span class="badge ${Number(m.cours_genere) ? 'green' : 'purple'}">${Number(m.cours_genere) ? 'Généré' : 'À générer'}</span></td>
      <td style="white-space:nowrap"><button class="btn btn-secondary btn-sm" data-act="use" title="Utiliser dans le simulateur"><i class="fas fa-crosshairs"></i></button>
        <button class="btn btn-secondary btn-sm" data-act="edit" title="Modifier"><i class="fas fa-edit"></i></button>
        <button class="btn btn-danger btn-sm" data-act="del" title="Supprimer"><i class="fas fa-trash"></i></button></td></tr>`).join('')
      || '<tr><td colspan="6" style="text-align:center;color:var(--text2)">Aucune zone</td></tr>';
  }
  function pick(lat, lng) {
    $('sim-lat').value = Number(lat).toFixed(6);
    $('sim-lon').value = Number(lng).toFixed(6);
    if (simMarker) simMarker.setLatLng([lat, lng]); else simMarker = L.marker([lat, lng], { icon: EB.pin('#f59e0b', '<i class="fas fa-bus"></i>', 28) }).addTo(map);
  }
  map.on('click', e => pick(e.latlng.lat, e.latlng.lng));
  $('geo-search').addEventListener('input', render);
  $('geo-list').addEventListener('click', async e => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const m = monuments.find(x => x.id == btn.closest('tr').dataset.id);
    if (btn.dataset.act === 'use') { pick(m.latitude, m.longitude); map.setView([m.latitude, m.longitude], 13); $('page-geofencing').scrollIntoView(); }
    if (btn.dataset.act === 'edit') openMonumentModal(m);
    if (btn.dataset.act === 'del' && confirm(`Supprimer la zone « ${m.nom} » ?`)) {
      const d = await post('handlers/monuments-handler.php', { action: 'delete_monument', id: m.id });
      if (!d.success) alert(d.message);
      load();
    }
  });
  $('form-simulation-gps').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = $('btn-simuler'), msg = $('sim-msg');
    btn.disabled = true;
    msg.style.color = 'var(--text2)';
    msg.textContent = 'Recherche du monument et génération du cours… (jusqu\'à 2 minutes)';
    try {
      const r = await fetch('api/simulate_gps.php', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ latitude: $('sim-lat').value, longitude: $('sim-lon').value, force: $('sim-force').checked }) });
      const d = await r.json();
      msg.style.color = d.success ? 'var(--success)' : 'var(--warning)';
      msg.textContent = d.message;
      if (d.id_cours) {
        const a = document.createElement('a');
        a.href = 'api/cours_download.php?id=' + d.id_cours; a.target = '_blank'; a.textContent = ' Ouvrir le PDF'; a.style.color = 'var(--accent)';
        msg.append(a);
      }
      load();
    } catch (err) {
      msg.style.color = 'var(--danger)';
      msg.textContent = 'Erreur lors de la simulation.';
    }
    btn.disabled = false;
  });
  window.openMonumentModal = m => {
    m = m || {};
    $('monument-id').value = m.id || '';
    $('monument-nom').value = m.nom || '';
    $('monument-gouvernorat').value = m.gouvernorat || '';
    $('monument-latitude').value = m.latitude || '';
    $('monument-longitude').value = m.longitude || '';
    $('monument-description').value = m.description || '';
    $('monument-rayon').value = m.rayon_detection_km || 1.5;
    document.querySelector('#modal-geo .modal-title').textContent = m.id ? 'Modifier la zone' : 'Nouvelle Zone Géofencing';
    $('btn-save-monument').innerHTML = '<i class="fas fa-save"></i> Enregistrer';
    $('modal-geo').classList.add('show');
  };
  window.closeMonumentModal = () => $('modal-geo').classList.remove('show');
  $('form-monument').addEventListener('submit', async e => {
    e.preventDefault();
    const v = id => $('monument-' + id).value;
    const d = await post('handlers/monuments-handler.php', { action: v('id') ? 'update_monument' : 'add_monument', id: v('id'), nom: v('nom'), gouvernorat: v('gouvernorat'),
      latitude: v('latitude'), longitude: v('longitude'), description: v('description'), rayon: v('rayon') });
    if (!d.success) { alert(d.message); return; }
    closeMonumentModal();
    load();
  });
  load();
});
</script>
