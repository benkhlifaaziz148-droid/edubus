<?php
require_once __DIR__ . '/../includes/stats.php';
$periods = ['semaine' => ['Semaine', 6], 'mois' => ['Mois', 29], 'annee' => ['Année', 364]];
$period = isset($periods[$_GET['periode'] ?? '']) ? $_GET['periode'] : 'mois';
$to = date('Y-m-d');
$from = date('Y-m-d', strtotime('-' . $periods[$period][1] . ' days'));

$history = eb_presence_history($pdo, $from, $to);
$rate = eb_presence_rate($history);
$eco = eb_eco_report($pdo, $from, $to);
$km = array_sum(array_column($eco, 'distance_km'));
$ecoAvg = eb_eco_average($eco);
$s = $pdo->prepare('SELECT DATE(COALESCE(heure_debut, date_trajet)) d, COUNT(*) n FROM trajet
                    WHERE DATE(COALESCE(heure_debut, date_trajet)) BETWEEN ? AND ? GROUP BY d ORDER BY d');
$s->execute([$from, $to]);
$trajets = $s->fetchAll(PDO::FETCH_KEY_PAIR);
$s = $pdo->prepare("SELECT COUNT(*) n, AVG(IF(total > 0, 100 * score / total, NULL)) pct FROM quiz_assignments
                    WHERE status = 'completed' AND completed_at >= ? AND completed_at < DATE_ADD(?, INTERVAL 1 DAY)");
$s->execute([$from, $to]);
$quiz = $s->fetch();
$cards = [
    ['🚌', $km ? number_format($km, 1, ',', ' ') . ' km' : '—', 'parcourus (GPS)'],
    ['🎓', $rate !== null ? "$rate %" : '—', 'de présence moyenne'],
    ['🌿', $ecoAvg !== null ? "$ecoAvg/100" : '—', "score d'éco-conduite moyen"],
    ['📝', $quiz['n'] ? $quiz['n'] . ' · ' . round($quiz['pct']) . ' %' : '—', 'quiz terminés · score moyen'],
];
?>
<div class="content active" id="page-stats">
  <div class="section-header">
    <div><div class="section-title">Statistiques Globales</div><div class="section-subtitle">Du <?= date('d/m/Y', strtotime($from)) ?> au <?= date('d/m/Y') ?></div></div>
    <div style="display:flex;gap:10px">
      <?php foreach ($periods as $key => [$label]): ?>
        <a class="btn <?= $key === $period ? 'btn-primary' : 'btn-secondary' ?>" href="?page=stats&periode=<?= $key ?>"><?= $label ?></a>
      <?php endforeach; ?>
      <button class="btn btn-secondary" onclick="document.getElementById('modal-rapport').classList.add('show')"><i class="fas fa-file-export"></i> Exporter</button>
    </div>
  </div>
  <div class="stats-grid">
    <?php foreach ($cards as [$icon, $value, $label]): ?>
      <div class="stat-card" style="text-align:center">
        <div style="font-size:2rem;margin-bottom:8px"><?= $icon ?></div>
        <div class="stat-num" style="font-size:1.6rem"><?= eb_h($value) ?></div>
        <div class="stat-label"><?= $label ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="grid-2">
    <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Présence par jour</div></div>
      <?php if ($history): ?><div class="chart-wrap"><canvas id="chartStatPresence"></canvas></div><?php else: ?><p style="color:var(--text2)">Aucun badge lu sur cette période.</p><?php endif; ?></div>
    <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-route"></i> Trajets par jour</div></div>
      <?php if ($trajets): ?><div class="chart-wrap"><canvas id="chartTrajets"></canvas></div><?php else: ?><p style="color:var(--text2)">Aucun trajet sur cette période.</p><?php endif; ?></div>
  </div>
</div>
<script>
window.EB_CHARTS = <?= eb_js([
    'chartStatPresence' => eb_chart_presence($pdo, $from, $to),
    'chartTrajets' => ['type' => 'bar', 'labels' => array_map(static fn($d) => date('d/m', strtotime($d)), array_keys($trajets)), 'datasets' => [eb_bar('Trajets', array_map('intval', array_values($trajets)), '#3b82f6')]],
]) ?>;
</script>
