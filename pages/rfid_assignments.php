<?php
// RFID assignments page - list students with their assigned RFID
require_once __DIR__ . "/../db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function colorForAssign($i) {
    $colors=["#3b82f6","#06b6d4","#8b5cf6","#10b981","#f59e0b","#ef4444","#ec4899","#84cc16","#f97316","#14b8a6"];
    return $colors[$i % count($colors)];
}

$stmt = $pdo->query(
    "SELECT e.idEleve, e.prenomeleve, e.nomeleve, e.classe, e.idBus, e.rfidCode\n" .
    "FROM eleve e\n" .
    "ORDER BY e.prenomeleve, e.nomeleve"
);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalStudents = count($students);
?>
<div class="content<?= (isset($currentPage) && $currentPage==='rfid_assignments') ? ' active' : '' ?>" id="page-rfid-assignments">
  <div class="section-header">
    <div>
      <div class="section-title">Affectation RFID</div>
      <div class="section-subtitle"><?= htmlspecialchars($totalStudents) ?> élève(s) listé(s)</div>
    </div>
  </div>
  <div class="card">
    <div class="table-wrap"><table>
      <thead><tr><th>Élève</th><th>Classe</th><th>Bus</th><th>RFID</th><th>Statut</th></tr></thead>
      <tbody>
        <?php if (!empty($students)) : ?>
          <?php foreach ($students as $i => $s) : ?>
            <?php $hasRfid = !empty($s['rfidCode']); ?>
            <tr>
              <td><div style="display:flex;align-items:center">
                <div class="student-avatar" style="background:<?= htmlspecialchars(colorForAssign($i)) ?>22;color:<?= htmlspecialchars(colorForAssign($i)) ?>">
                  <?= htmlspecialchars(substr($s['nomeleve'] ?? '', 0, 1) . substr($s['prenomeleve'] ?? '', 0, 1)) ?>
                </div>
                <span style="font-weight:600"><?= htmlspecialchars(($s['prenomeleve'] ?? '') . ' ' . ($s['nomeleve'] ?? '')) ?></span>
              </div></td>
              <td><span class="badge purple"><?= htmlspecialchars($s['classe'] ?? '') ?></span></td>
              <td><span class="badge blue"><?= htmlspecialchars($s['idBus'] ? 'Bus '.$s['idBus'] : '') ?></span></td>
              <td style="font-family:monospace;font-size:.78rem;color:var(--text2)"><?= htmlspecialchars($s['rfidCode'] ?? '') ?></td>
              <td><?= $hasRfid ? '<span class="badge green">Assigné</span>' : '<span class="badge yellow">Non assigné</span>' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" style="text-align:center;color:var(--text2)">Aucun élève enregistré.</td></tr>
        <?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
