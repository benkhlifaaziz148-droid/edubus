<?php
// RFID assignments page - manage RFID pool and student assignments
require_once __DIR__ . "/../db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function colorForAssign($i) {
    $colors=["#3b82f6","#06b6d4","#8b5cf6","#10b981","#f59e0b","#ef4444","#ec4899","#84cc16","#f97316","#14b8a6"];
    return $colors[$i % count($colors)];
}

$successMessage = $_SESSION['flash_success'] ?? null;
$errorMessage = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$today = date('Y-m-d');
$stmt = $pdo->prepare(
    "SELECT e.idEleve, e.prenomeleve, e.nomeleve, e.classe, b.numbus, e.rfidCode,
            pd.heure_montee, pd.heure_descente
     FROM eleve e
     LEFT JOIN bus b ON b.idBus = e.idBus
     LEFT JOIN presence_daily pd ON e.idEleve = pd.idEleve AND pd.date_presence = :today
     ORDER BY e.prenomeleve, e.nomeleve"
);
$stmt->execute([':today' => $today]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalStudents = count($students);

$rfidPool = [];
try {
    $rfidPool = $pdo->query(
        "SELECT r.*, CONCAT(e.prenomeleve, ' ', e.nomeleve) AS eleve_nom
         FROM rfid r
         LEFT JOIN eleve e ON r.idEleve = e.idEleve
         ORDER BY r.statut DESC, r.codeRfid ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Failed loading rfid pool: ' . $e->getMessage());
}

$availableRfids = array_filter($rfidPool, fn($r) => $r['statut'] === 'actif' && empty($r['idEleve']));
?>
<div class="content<?= (isset($currentPage) && $currentPage==='rfid_assignments') ? ' active' : '' ?>" id="page-rfid-assignments">
  <?php if ($successMessage): ?>
    <div class="alert-item success" style="border-left-color:var(--success);margin-bottom:16px">
      <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
    </div>
  <?php endif; ?>
  <?php if ($errorMessage): ?>
    <div class="alert-item error" style="border-left-color:var(--danger);margin-bottom:16px">
      <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($errorMessage) ?></div>
    </div>
  <?php endif; ?>
  <div class="section-header">
    <div>
      <div class="section-title">Affectation RFID</div>
      <div class="section-subtitle"><?= htmlspecialchars($totalStudents) ?> élève(s) · <?= count($availableRfids) ?> carte(s) disponible(s)</div>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('modal-add-rfid').classList.add('show')">
      <i class="fas fa-plus"></i> Ajouter carte RFID
    </button>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-users"></i> Affectations élèves & Présence du jour</div></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Élève</th><th>Classe</th><th>Bus</th><th>RFID</th><th>Heure Montée</th><th>Heure Descente</th><th>Statut RFID</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--text2)">Aucun élève enregistré.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $i => $s): ?>
            <?php $hasRfid = !empty($s['rfidCode']); ?>
            <tr>
              <td><div style="display:flex;align-items:center">
                <div class="student-avatar" style="background:<?= htmlspecialchars(colorForAssign($i)) ?>22;color:<?= htmlspecialchars(colorForAssign($i)) ?>">
                  <?= htmlspecialchars(substr($s['nomeleve'] ?? '', 0, 1) . substr($s['prenomeleve'] ?? '', 0, 1)) ?>
                </div>
                <span style="font-weight:600"><?= htmlspecialchars(($s['prenomeleve'] ?? '') . ' ' . ($s['nomeleve'] ?? '')) ?></span>
              </div></td>
              <td><span class="badge purple"><?= htmlspecialchars($s['classe'] ?? '') ?></span></td>
              <td><span class="badge blue"><?= htmlspecialchars($s['numbus'] !== null ? 'Bus ' . $s['numbus'] : '—') ?></span></td>
              <td style="font-family:monospace;font-size:.78rem;color:var(--text2)"><?= htmlspecialchars($s['rfidCode'] ?? '') ?></td>
              <td style="font-family:monospace;font-size:.85rem;color:<?= !empty($s['heure_montee']) ? 'var(--success)' : 'var(--text2)' ?>"><?= !empty($s['heure_montee']) ? date('H:i', strtotime($s['heure_montee'])) : '—' ?></td>
              <td style="font-family:monospace;font-size:.85rem;color:<?= !empty($s['heure_descente']) ? 'var(--warning)' : 'var(--text2)' ?>"><?= !empty($s['heure_descente']) ? date('H:i', strtotime($s['heure_descente'])) : '—' ?></td>
              <td><?= $hasRfid ? '<span class="badge green">Assigné</span>' : '<span class="badge yellow">Non assigné</span>' ?></td>
              <td style="white-space:nowrap">
                <?php if ($hasRfid): ?>
                  <form method="post" style="display:inline" onsubmit="return confirm('Désassigner ce RFID ?')">
                    <input type="hidden" name="unassign_rfid" value="<?= (int)$s['idEleve'] ?>">
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-unlink"></i></button>
                  </form>
                <?php elseif (!empty($availableRfids)): ?>
                  <form method="post" style="display:inline-flex;gap:4px;align-items:center">
                    <input type="hidden" name="assign_rfid" value="1">
                    <input type="hidden" name="eleve_id" value="<?= (int)$s['idEleve'] ?>">
                    <select name="codeRfid" class="form-control" style="max-width:140px;font-size:.78rem;padding:4px 8px" required>
                      <option value="">— RFID —</option>
                      <?php foreach ($availableRfids as $r): ?>
                        <option value="<?= htmlspecialchars($r['codeRfid']) ?>"><?= htmlspecialchars($r['codeRfid']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-link"></i></button>
                  </form>
                <?php else: ?>
                  <a href="?page=eleves" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table></div>
  </div>

  <div class="card" style="margin-top:20px">
    <div class="card-header"><div class="card-title"><i class="fas fa-id-card"></i> Cartes RFID</div></div>
    <p style="font-size:.82rem;color:var(--text2);margin-bottom:12px">Une carte inconnue badgée dans le bus est ajoutée ici automatiquement : il suffit de l'affecter à un élève.</p>
    <div class="table-wrap"><table>
      <thead><tr><th>Code</th><th>Élève</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rfidPool as $r): $on = $r['statut'] === 'actif'; ?>
          <tr>
            <td style="font-family:monospace"><?= eb_h($r['codeRfid']) ?></td>
            <td><?= eb_h($r['eleve_nom'] ?? '—') ?></td>
            <td><span class="badge <?= $on ? 'green' : 'red' ?>"><?= $on ? 'Active' : 'Désactivée' ?></span></td>
            <td style="white-space:nowrap">
              <form method="post" style="display:inline"<?= $on && $r['idEleve'] ? ' onsubmit="return confirm(\'Désactiver cette carte ? Elle sera retirée à l\\\'élève.\')"' : '' ?>>
                <input type="hidden" name="toggle_rfid" value="<?= (int)$r['idRfid'] ?>">
                <input type="hidden" name="new_status" value="<?= $on ? 'desactive' : 'actif' ?>">
                <button class="btn btn-secondary btn-sm" title="<?= $on ? 'Désactiver' : 'Activer' ?>"><i class="fas <?= $on ? 'fa-ban' : 'fa-check' ?>"></i></button>
              </form>
              <?php if (!$r['idEleve']): ?>
                <form method="post" style="display:inline" onsubmit="return confirm('Supprimer cette carte ?')">
                  <input type="hidden" name="delete_rfid" value="<?= (int)$r['idRfid'] ?>">
                  <button class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rfidPool): ?><tr><td colspan="4" style="text-align:center;color:var(--text2)">Aucune carte enregistrée.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>

<div class="overlay" id="modal-add-rfid">
  <div class="modal">
    <form method="post">
      <input type="hidden" name="add_rfid" value="1">
      <div class="modal-header">
        <div class="modal-title">Ajouter une carte RFID</div>
        <button type="button" class="modal-close" onclick="document.getElementById('modal-add-rfid').classList.remove('show')"><i class="fas fa-times"></i></button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Code RFID</label>
          <input class="form-control" name="codeRfid" placeholder="Ex: A1B2C3D4" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-add-rfid').classList.remove('show')">Annuler</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
      </div>
    </form>
  </div>
</div>
