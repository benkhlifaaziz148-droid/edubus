<?php
require_once __DIR__ . '/../includes/gps.php';
$last = $pdo->query('SELECT DATE(MAX(dateHeure)) FROM gps')->fetchColumn();
$tiles = [
    ['eco-speed-current', 'Dernière vitesse (km/h)', 'fa-tachometer-alt', 'var(--accent)'],
    ['eco-speed-min', 'Vitesse minimum (km/h)', 'fa-angle-double-down', 'var(--success)'],
    ['eco-speed-max', 'Vitesse maximum (km/h)', 'fa-angle-double-up', 'var(--warning)'],
    ['eco-score-overall', "Score d'éco-conduite moyen", 'fa-leaf', 'var(--accent3)'],
];
?>
<div class="content active" id="page-eco">
  <div class="section-header">
    <div><div class="section-title">Éco-Conduite</div><div class="section-subtitle">Vitesse, accélérations et freinages mesurés par le GPS</div></div>
    <div style="display:flex;gap:10px;align-items:center">
      <?php if ($last && $last !== date('Y-m-d')): ?>
        <button class="btn btn-secondary btn-sm" onclick="const d = document.getElementById('eco-date-filter'); d.value = '<?= $last ?>'; d.dispatchEvent(new Event('change'))">Dernier trajet : <?= date('d/m/Y', strtotime($last)) ?></button>
      <?php endif; ?>
      <input type="date" id="eco-date-filter" class="form-control" style="max-width:160px" aria-label="Date" value="<?= date('Y-m-d') ?>" data-today="<?= date('Y-m-d') ?>">
    </div>
  </div>
  <div class="stats-grid" style="margin-bottom:20px">
    <?php foreach ($tiles as [$id, $label, $icon, $color]): ?>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--surface3);color:<?= $color ?>"><i class="fas <?= $icon ?>"></i></div>
        <div class="stat-num" id="<?= $id ?>">—</div>
        <div class="stat-label"><?= $label ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="grid-2" style="margin-bottom:20px">
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="fas fa-chart-area"></i> Vitesse GPS (km/h)</div></div>
      <div class="chart-wrap"><canvas id="chartDriving"></canvas></div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="fas fa-trophy"></i> Classement des chauffeurs</div></div>
      <div id="eco-ranking"></div>
      <p style="font-size:.75rem;color:var(--text3);margin-top:12px">Score sur 100 : −5 par excès au-delà de <?= EB_SPEED_LIMIT ?> km/h, −3 par accélération ou freinage brusque (<?= (int)EB_HARSH_KMH_S ?> km/h par seconde).</p>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-history"></i> Positions GPS du jour choisi</div></div>
    <div id="eco-gps-table-wrap" style="color:var(--text3)">Chargement…</div>
  </div>
</div>
