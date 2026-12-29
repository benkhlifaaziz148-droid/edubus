<?php
require_once __DIR__ . '/../includes/stats.php';
$today = date('Y-m-d');
$buses = eb_bus_positions($pdo);
$presence = eb_presence_report($pdo, $today)['summary'];
$s = $pdo->prepare('SELECT COUNT(*) FROM presence_daily WHERE date_presence = ? AND (heure_montee IS NOT NULL OR heure_descente IS NOT NULL)');
$s->execute([date('Y-m-d', strtotime('-1 day'))]);
$diff = $presence['present'] - (int)$s->fetchColumn();
$active = count(array_filter($buses, static fn($b) => $b['etat'] === 'actif'));
$alertCount = (int)$pdo->query('SELECT COUNT(*) FROM alerts WHERE read_at IS NULL')->fetchColumn();
$alerts = $pdo->query('SELECT * FROM alerts ORDER BY created_at DESC, id DESC LIMIT 4')->fetchAll();
$eco = eb_eco_report($pdo, date('Y-m-d', strtotime('-6 days')), $today);
$ecoAvg = eb_eco_average($eco);
$ecoRated = array_values(array_filter($eco, static fn($r) => $r['score'] !== null));
$trajets = $pdo->query("SELECT t.*, b.numbus, b.immatriculation FROM trajet t LEFT JOIN bus b ON b.idBus = t.idBus
                        ORDER BY (t.statut = 'en_cours') DESC, t.date_trajet DESC, t.idTrajet DESC LIMIT 5")->fetchAll();
$running = count(array_filter($trajets, static fn($t) => $t['statut'] === 'en_cours'));
$quiz = $pdo->query("SELECT COUNT(CASE WHEN status = 'completed' THEN 1 END) fait, COUNT(CASE WHEN status <> 'completed' THEN 1 END) reste FROM quiz_assignments")->fetch();
$chartPresence = eb_chart_presence($pdo, date('Y-m-d', strtotime('-6 days')), $today);
$levels = ['critical' => 'danger', 'danger' => 'danger', 'warning' => 'warning', 'success' => 'success'];
?>
<div class="content active" id="page-dashboard">
  <?php eb_flash(); ?>
  <div class="section-header">
    <div>
      <div class="section-title">Vue d'ensemble</div>
      <div class="section-subtitle"><?= date('d/m/Y') ?> — <?= $running ? "$running trajet(s) en cours" : 'Aucun trajet en cours' ?></div>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('modal-rapport').classList.add('show')"><i class="fas fa-file-export"></i> Exporter Rapport</button>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(59,130,246,.15);color:var(--accent)"><i class="fas fa-user-graduate"></i></div>
      <div class="stat-num"><?= $presence['present'] ?><span style="font-size:1rem;color:var(--text3)">/<?= $presence['total'] ?></span></div>
      <div class="stat-label">Élèves transportés aujourd'hui</div>
      <div class="stat-change <?= $diff >= 0 ? 'up' : 'down' ?>"><?= ($diff > 0 ? '+' : '') . $diff ?> par rapport à hier</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(16,185,129,.15);color:var(--success)"><i class="fas fa-bus"></i></div>
      <div class="stat-num"><?= $active ?><span style="font-size:1rem;color:var(--text3)">/<?= count($buses) ?></span></div>
      <div class="stat-label">Bus en route</div>
      <div class="stat-change" style="color:var(--text3)">Position GPS de moins de <?= EB_BUS_ACTIVE_MIN ?> min</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(245,158,11,.15);color:var(--warning)"><i class="fas fa-shield-alt"></i></div>
      <div class="stat-num"><?= $alertCount ?></div>
      <div class="stat-label">Alertes sécurité non traitées</div>
      <div class="stat-change <?= $alertCount ? 'down' : 'up' ?>"><?= $alertCount ? 'Nécessite attention' : 'Tout est normal' ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(16,185,129,.15);color:var(--success)"><i class="fas fa-leaf"></i></div>
      <div class="stat-num"><?= $ecoAvg ?? '—' ?><span style="font-size:1rem;color:var(--text3)">/100</span></div>
      <div class="stat-label">Score éco-conduite moyen</div>
      <div class="stat-change" style="color:var(--text3)"><?= $ecoAvg === null ? 'Aucune mesure sur 7 jours' : '7 derniers jours' ?></div>
    </div>
  </div>

  <div class="grid-2">
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-map-marked-alt"></i> Suivi GPS</div>
        <div style="display:flex;gap:12px;align-items:center"><span id="gps-status" style="font-size:.78rem;color:var(--text3)">Connexion…</span><a href="?page=gps" class="card-action">Vue complète →</a></div>
      </div>
      <div id="map-dashboard" style="height:400px;border-radius:12px"></div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="fas fa-bell"></i> Alertes récentes</div><a href="?page=alertes" class="card-action">Tout voir →</a></div>
      <div id="dashboard-recent-alerts">
        <?php foreach ($alerts as $a): $c = $levels[$a['level'] ?? ''] ?? 'accent'; ?>
          <div class="alert-item" style="border-left:3px solid var(--<?= $c ?>);opacity:<?= $a['read_at'] ? '.65' : '1' ?>">
            <div style="flex:1"><div class="alert-title"><?= eb_h($a['message']) ?></div>
              <div class="alert-time"><?= eb_h(eb_ago($a['created_at'])) ?> · <?= $a['read_at'] ? 'Traitée' : 'Non traitée' ?></div></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$alerts): ?><div class="no-alerts" style="color:var(--text2)">Aucune alerte.</div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:24px">
    <div class="card-header"><div class="card-title"><i class="fas fa-route"></i> Trajets planifiés</div><a href="?page=trajets" class="card-action">Gérer →</a></div>
    <?php foreach ($trajets as $t): ?>
      <div class="alert-item info" style="margin-bottom:10px">
        <div style="flex:1">
          <div class="alert-title"><?= eb_h($t['nomTrajet']) ?> <?php if ($t['statut'] === 'en_cours'): ?><span class="badge green">En cours</span><?php endif; ?></div>
          <div class="alert-msg"><?= $t['numbus'] !== null ? 'Bus ' . eb_h($t['numbus']) . ' · ' . eb_h($t['immatriculation']) : 'Bus non assigné' ?> · <?= number_format((float)$t['distance_km'], 2, ',', ' ') ?> km</div>
          <div class="alert-time"><?= $t['date_trajet'] ? date('d/m/Y H:i', strtotime($t['date_trajet'])) : 'Date non définie' ?></div>
        </div>
        <a class="btn btn-secondary btn-sm" href="?page=gps&view_trajet=<?= (int)$t['idTrajet'] ?>" title="Voir sur la carte"><i class="fas fa-map"></i></a>
      </div>
    <?php endforeach; ?>
    <?php if (!$trajets): ?><div style="color:var(--text2)">Aucun trajet enregistré.</div><?php endif; ?>
  </div>

  <div class="grid-3">
    <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Présence — 7 jours</div></div>
      <?php if ($chartPresence['labels']): ?><div class="chart-wrap"><canvas id="chartPresence"></canvas></div><?php else: ?><p style="color:var(--text2)">Aucun badge lu cette semaine.</p><?php endif; ?></div>
    <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-leaf"></i> Éco-conduite par bus</div></div>
      <?php if ($ecoRated): ?><div class="chart-wrap"><canvas id="chartEco"></canvas></div><?php else: ?><p style="color:var(--text2)">Aucune vitesse mesurée cette semaine.</p><?php endif; ?></div>
    <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-graduation-cap"></i> Quiz assignés</div></div>
      <?php if ($quiz['fait'] + $quiz['reste']): ?><div class="chart-wrap"><canvas id="chartEduc"></canvas></div><?php else: ?><p style="color:var(--text2)">Aucun quiz assigné.</p><?php endif; ?></div>
  </div>
</div>
<script>
window.EB_CHARTS = <?= eb_js([
    'chartPresence' => $chartPresence,
    'chartEco' => ['type' => 'bar', 'labels' => array_map(static fn($r) => 'Bus ' . $r['numbus'], $ecoRated), 'datasets' => [eb_bar('Score /100', array_column($ecoRated, 'score'), '#10b981')]],
    'chartEduc' => ['type' => 'doughnut', 'labels' => ['Terminés', 'À faire'], 'datasets' => [['data' => [(int)$quiz['fait'], (int)$quiz['reste']], 'backgroundColor' => ['#8b5cf6', '#334155'], 'borderWidth' => 0]],
                    'opts' => ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]]],
]) ?>;
document.addEventListener('DOMContentLoaded', () => {
  EB.liveBuses(EB.map('map-dashboard'), <?= eb_js($buses) ?>, e => {
    if (e.text) document.getElementById('gps-status').textContent = e.text;
  });
  document.addEventListener('edubus:alert', e => {
    const box = document.getElementById('dashboard-recent-alerts');
    box.querySelector('.no-alerts')?.remove();
    box.insertAdjacentHTML('afterbegin', `<div class="alert-item" style="border-left:3px solid var(--danger)"><div style="flex:1"><div class="alert-title">${EB.esc(e.detail.message)}</div><div class="alert-time">À l'instant · Non traitée</div></div></div>`);
    while (box.children.length > 4) box.lastElementChild.remove();
  });
});
</script>
