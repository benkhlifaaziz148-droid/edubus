<?php
require_once __DIR__ . '/../includes/gps.php';
$buses = eb_bus_positions($pdo);
$count = array_count_values(array_column($buses, 'etat'));
$alertCount = (int)$pdo->query('SELECT COUNT(*) FROM alerts WHERE read_at IS NULL')->fetchColumn();
$trajet = null;
if (!empty($_GET['view_trajet'])) {
    $s = $pdo->prepare('SELECT * FROM trajet WHERE idTrajet = ?');
    $s->execute([(int)$_GET['view_trajet']]);
    $trajet = $s->fetch() ?: null;
}
$labels = ['actif' => ['green', 'En route'], 'inactif' => ['yellow', 'Arrêté'], 'inconnu' => ['blue', 'Aucune position']];
$lastDay = $pdo->query('SELECT DATE(MAX(dateHeure)) FROM gps')->fetchColumn() ?: date('Y-m-d');
?>
<div class="content active" id="page-gps">
  <?php eb_flash(); ?>
  <div class="section-header">
    <div><div class="section-title">Carte GPS Temps Réel</div><div class="section-subtitle"><?= $trajet ? 'Trajet affiché : ' . eb_h($trajet['nomTrajet']) : 'Position de tous les bus' ?> · <span id="gps-status">Connexion…</span></div></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button class="btn btn-secondary" id="traffic-btn"><i class="fas fa-traffic-light"></i> Trafic en direct</button>
      <a class="btn btn-primary" href="?page=trajets&new=1"><i class="fas fa-route"></i> Planifier Trajet</a>
    </div>
  </div>
  <div class="mini-stats">
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--success)" id="gps-active"><?= $count['actif'] ?? 0 ?></div><div class="mini-stat-label">Bus en route</div></div>
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--warning)" id="gps-stopped"><?= count($buses) - ($count['actif'] ?? 0) ?></div><div class="mini-stat-label">Arrêtés ou sans signal</div></div>
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--danger)"><?= $alertCount ?></div><div class="mini-stat-label">Alertes non traitées</div></div>
  </div>
  <div class="card" style="margin-bottom:20px">
    <form id="gps-history" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px">
      <strong style="font-size:.85rem"><i class="fas fa-history"></i> Historique</strong>
      <select class="form-control" name="idBus" style="max-width:180px" aria-label="Bus" required>
        <?php foreach ($buses as $b): ?><option value="<?= (int)$b['idBus'] ?>">Bus <?= eb_h($b['numbus']) ?></option><?php endforeach; ?>
      </select>
      <input class="form-control" type="date" name="date" style="max-width:170px" aria-label="Date" value="<?= $lastDay ?>" required>
      <button class="btn btn-secondary btn-sm">Afficher le parcours</button>
      <span id="gps-history-msg" style="font-size:.82rem;color:var(--text2)"></span>
    </form>
    <div id="map-dashboard" style="height:520px;border-radius:12px"></div>
    <div style="display:flex;gap:18px;font-size:.8rem;margin-top:12px;color:var(--text2)">
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#16a34a"></span> Bus en route</span>
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#64748b"></span> Dernière position connue</span>
      <span><span style="display:inline-block;width:18px;height:4px;background:#f59e0b;vertical-align:middle"></span> Parcours historique</span>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-list"></i> Détail des bus</div></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Bus</th><th>Chauffeur</th><th>Élèves</th><th>Vitesse</th><th>Dernière position</th><th>État</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($buses as $b): [$color, $label] = $labels[$b['etat']]; ?>
          <tr data-bus="<?= (int)$b['idBus'] ?>">
            <td style="font-weight:600">Bus <?= eb_h($b['numbus']) ?></td>
            <td><?= eb_h($b['chauffeur'] ?: '—') ?></td>
            <td><?= (int)$b['eleves'] ?>/<?= (int)$b['capacite'] ?></td>
            <td data-speed><?= $b['vitesse'] !== null ? eb_h($b['vitesse']) . ' km/h' : '—' ?></td>
            <td data-when><?= $b['dateHeure'] ? date('d/m/Y H:i', strtotime($b['dateHeure'])) : '—' ?></td>
            <td data-state><span class="badge <?= $color ?>"><?= $label ?></span></td>
            <td><button class="btn btn-secondary btn-sm" data-focus title="Centrer la carte"><i class="fas fa-crosshairs"></i></button></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$buses): ?><tr><td colspan="7" style="text-align:center;color:var(--text2)">Aucun bus enregistré.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const buses = <?= eb_js($buses) ?>, trajet = <?= eb_js($trajet) ?>;
  const map = EB.map('map-dashboard');
  const live = EB.liveBuses(map, buses, e => {
    if (e.text) document.getElementById('gps-status').textContent = 'GPS : ' + e.text;
    if (!e.bus) return;
    const row = document.querySelector(`tr[data-bus="${e.bus.idBus}"]`);
    row.querySelector('[data-speed]').textContent = e.bus.vitesse === null ? '—' : Number(e.bus.vitesse).toFixed(1) + ' km/h';
    row.querySelector('[data-when]').textContent = 'En direct';
    row.querySelector('[data-state]').innerHTML = '<span class="badge green">En route</span>';
    const n = buses.filter(b => b.etat === 'actif').length;
    document.getElementById('gps-active').textContent = n;
    document.getElementById('gps-stopped').textContent = buses.length - n;
  });
  document.querySelectorAll('[data-focus]').forEach(b => b.addEventListener('click', () => live.focus(b.closest('tr').dataset.bus)));
  if (trajet) EB.routePlanner(map, trajet);

  const traffic = L.tileLayer('https://mt1.google.com/vt?lyrs=m@221097413,traffic&x={x}&y={y}&z={z}', { attribution: '&copy; Google', maxZoom: 19 });
  const tb = document.getElementById('traffic-btn');
  tb.addEventListener('click', () => {
    const on = !map.hasLayer(traffic);
    map.removeLayer(on ? map.base : traffic).addLayer(on ? traffic : map.base);
    tb.className = 'btn ' + (on ? 'btn-primary' : 'btn-secondary');
  });

  let track = null;
  document.getElementById('gps-history').addEventListener('submit', async e => {
    e.preventDefault();
    const msg = document.getElementById('gps-history-msg');
    msg.textContent = 'Chargement…';
    try {
      const q = new URLSearchParams(new FormData(e.target));
      const j = await (await fetch('api/eco-gps.php?limit=5000&' + q)).json();
      if (track) { track.remove(); track = null; }
      if (!j.data.length) { msg.textContent = 'Aucune position ce jour-là.'; return; }
      const pts = [...j.data].reverse().map(p => [Number(p.latitude), Number(p.longitude)]);
      track = L.featureGroup([L.polyline(pts, { color: '#f59e0b', weight: 5 }), L.circleMarker(pts[0], { color: '#16a34a' }).bindPopup('Début'), L.circleMarker(pts[pts.length - 1], { color: '#ef4444' }).bindPopup('Fin')]).addTo(map);
      map.fitBounds(track.getBounds(), { padding: [40, 40], maxZoom: 16 });
      const r = j.report.find(x => x.idBus == q.get('idBus'));
      msg.textContent = `${pts.length} position(s)${r ? ' · ' + r.distance_km + ' km' : ''}`;
    } catch (err) { msg.textContent = 'Impossible de charger le parcours.'; }
  });
});
</script>
