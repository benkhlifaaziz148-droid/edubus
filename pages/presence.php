<?php
require_once __DIR__ . '/../includes/presence.php';
$date = eb_valid_date($_GET['date'] ?? null);
$sync = eb_presence_sync($pdo, $date);
$report = eb_presence_report($pdo, $date);
$sum = $report['summary'];
$history = array_reverse(eb_presence_history($pdo, date('Y-m-d', strtotime('-60 days')), date('Y-m-d')), true);
$badges = ['present' => ['green', 'Présent'], 'absent' => ['red', 'Absent'], 'pending' => ['yellow', 'Non badgé']];
?>
<div class="content active" id="page-presence">
  <div class="section-header">
    <div><div class="section-title">Présence RFID / NFC</div><div class="section-subtitle"><?= date('d/m/Y', strtotime($date)) ?></div></div>
    <div style="display:flex;gap:10px;align-items:center">
      <input type="date" class="form-control" style="max-width:180px" value="<?= $date ?>" aria-label="Date" onchange="if (this.value) location.href = '?page=presence&date=' + this.value">
      <a class="btn btn-secondary" href="export.php?type=presence&format=csv&from=<?= $date ?>&to=<?= $date ?>"><i class="fas fa-file-export"></i> Exporter</a>
    </div>
  </div>
  <?php if (!$sync['ok']): ?>
    <div class="alert-item warning" style="margin-bottom:16px"><div style="flex:1;color:var(--warning)"><i class="fas fa-exclamation-triangle"></i>
      <?= eb_h($sync['error']) ?> : seules les données déjà enregistrées localement sont affichées.</div></div>
  <?php endif; ?>
  <div class="mini-stats">
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--success)"><?= $sum['present'] ?></div><div class="mini-stat-label">Présents</div></div>
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--danger)"><?= $sum['absent'] ?></div><div class="mini-stat-label">Absents</div></div>
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--warning)"><?= $sum['pending'] ?></div><div class="mini-stat-label">Non badgés</div></div>
  </div>
  <div class="card">
    <div class="tabs" id="presence-tabs">
      <div class="tab active" data-filter="">Tous</div>
      <div class="tab" data-filter="present">Présents</div>
      <div class="tab" data-filter="absent">Absents</div>
      <div class="tab" data-filter="history">Historique</div>
    </div>
    <div class="table-wrap" id="presence-day">
      <table>
        <thead><tr><th>Élève</th><th>Classe</th><th>Bus</th><th>Montée</th><th>Descente</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach ($report['children'] as $c): [$color, $label] = $badges[$c['status']]; ?>
            <tr data-status="<?= $c['status'] ?>">
              <td style="font-weight:600"><?= eb_h($c['name']) ?></td>
              <td><?= eb_h($c['classe'] ?: '—') ?></td>
              <td><?= eb_h($c['bus'] ?: '—') ?></td>
              <td><?= $c['heureMontee'] ?: '—' ?></td>
              <td><?= $c['heureDescente'] ?: '—' ?></td>
              <td><span class="badge <?= $color ?>"><?= $label ?></span></td>
            </tr>
          <?php endforeach; ?>
          <tr id="presence-empty" style="display:<?= $report['children'] ? 'none' : '' ?>"><td colspan="6" style="text-align:center;color:var(--text2)">Aucun élève</td></tr>
        </tbody>
      </table>
    </div>
    <div class="table-wrap" id="presence-history" style="display:none">
      <table>
        <thead><tr><th>Date</th><th>Présents</th><th>Absents</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($history as $d => $h): ?>
            <tr><td><?= date('d/m/Y', strtotime($d)) ?></td><td><?= $h['present'] ?></td><td><?= $h['absent'] ?></td><td><a href="?page=presence&date=<?= $d ?>" class="card-action">Voir</a></td></tr>
          <?php endforeach; ?>
          <?php if (!$history): ?><tr><td colspan="4" style="text-align:center;color:var(--text2)">Aucun badge lu ces 60 derniers jours</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('#presence-tabs .tab').forEach(tab => tab.addEventListener('click', () => {
  const f = tab.dataset.filter, history = f === 'history';
  document.getElementById('presence-day').style.display = history ? 'none' : '';
  document.getElementById('presence-history').style.display = history ? '' : 'none';
  let shown = 0;
  document.querySelectorAll('#presence-day tr[data-status]').forEach(r => {
    const ok = !f || r.dataset.status === f;
    r.style.display = ok ? '' : 'none';
    shown += ok;
  });
  document.getElementById('presence-empty').style.display = shown ? 'none' : '';
}));
</script>
