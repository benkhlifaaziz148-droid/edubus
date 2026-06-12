<?php
// Bus page - pull live data from database
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function colorFor($i) {
    $colors=['#3b82f6','#06b6d4','#8b5cf6','#10b981','#f59e0b','#ef4444','#ec4899','#84cc16','#f97316','#14b8a6'];
    return $colors[$i % count($colors)];
}
function statusBadge($s) {
    $map=['active'=>['green','En route'],'late'=>['yellow','En retard'],'alert'=>['red','Alerte'],'maintenance'=>['blue','Maintenance'],'present'=>['green','Présent'],'absent'=>['red','Absent']];
    $m=$map[$s] ?? ['blue',$s];
    return "<span class=\"badge {$m[0]}\">{$m[1]}</span>";
}

// Handler moved to handlers/bus-handler.php to process POST before HTML output

$editBus = null;
if (!empty($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM bus WHERE idBus = :id');
    $stmt->execute([':id' => intval($_GET['edit'])]);
    $editBus = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handler moved to handlers/bus-handler.php to process POST before HTML output

// fetch bus list with driver name and student count
$stmt = $pdo->query(
    'SELECT b.*, c.nomchauffeur AS driver, c.prenomchauffeur AS driver_prenom, c.email_chauffeur AS driver_email,
            (SELECT COUNT(*) FROM eleve e WHERE e.idBus = b.idBus) AS students
     FROM bus b
     LEFT JOIN chauffeur c ON b.idchauffeur = c.idchauffeur
     ORDER BY b.numbus'
);
$buses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// fetch drivers for dropdown
$driverStmt = $pdo->query('SELECT idchauffeur, CONCAT(prenomchauffeur, " ", nomchauffeur) AS fullname FROM chauffeur ORDER BY nomchauffeur');
$drivers = $driverStmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($buses);
$active = 0;
foreach ($buses as $b) {
    if (in_array($b['status'] ?? '', ['active','late','alert'])) {
        $active++;
    }
}

$successMessage = null;
$errorMessage = null;
if (!empty($_SESSION['flash_success'])) {
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $errorMessage = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}
?>
<div class="content<?= (isset($currentPage) && $currentPage==='bus') ? ' active' : '' ?>" id="page-bus">
    <?php if (!empty($successMessage)): ?>
      <div class="alert-item success" style="border-left-color:var(--success);">
        <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
      </div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
      <div class="alert-item error" style="border-left-color:var(--danger);">
        <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($errorMessage) ?></div>
      </div>
    <?php endif; ?>
    <div class="section-header">
      <div><div class="section-title">Gestion des Bus</div>
          <div class="section-subtitle"><?= htmlspecialchars("$total bus enregistrés · $active actifs") ?></div>
      </div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-bus').classList.add('show')"><i class="fas fa-plus"></i> Ajouter Bus</button>
    </div>
    <div class="card">
      <div style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <input class="form-control" style="max-width:260px" placeholder="Rechercher un bus..." id="bus-search">
        <select class="form-control" style="max-width:160px" id="bus-driver-filter">
          <option value="">Tous les chauffeurs</option>
          <?php foreach ($drivers as $d): ?>
            <option value="<?= htmlspecialchars($d['idchauffeur']) ?>"><?= htmlspecialchars($d['fullname']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div id="bus-table-wrap">
        <div class="table-wrap"><table>
          <thead><tr><th>Bus</th><th>Chauffeur</th><th>Plaque</th><th>Élèves</th><th>Capacité</th><th>Modèle</th><th>Actions</th></tr></thead>
          <tbody>
            <?php if (!empty($buses)): ?>
              <?php foreach ($buses as $i => $b): ?>
              <tr data-bus-id="<?= htmlspecialchars($b['idBus'] ?? '') ?>" data-bus-driver="<?= htmlspecialchars($b['idchauffeur'] ?? '') ?>">
                <td><div style="display:flex;align-items:center;gap:10px">
                  <div class="bus-num" style="background:<?= htmlspecialchars(colorFor($i)) ?>22;color:<?= htmlspecialchars(colorFor($i)) ?>"><?= htmlspecialchars($b['numbus']) ?></div>
                  <span style="font-weight:600">Bus <?= htmlspecialchars($b['numbus']) ?></span></div></td>
                <td><?= htmlspecialchars(($b['driver_prenom'] ?? '') . ' ' . ($b['driver'] ?? '')) ?>
                <?php if (!empty($b['driver_email'])): ?><br><small style="color:var(--text2);font-size:.75rem"><?= htmlspecialchars($b['driver_email']) ?></small><?php endif; ?></td>
                <td style="color:var(--text2);font-size:.8rem"><?= htmlspecialchars($b['immatriculation'] ?? '') ?></td>
                <td><span style="font-weight:600"><?= htmlspecialchars($b['students'] ?? 0) ?></span></td>
                <td><?= htmlspecialchars($b['capacite'] ?? '') ?></td>
                <td><?= htmlspecialchars($b['modele'] ?? '') ?></td>
                <td><div style="display:flex;gap:6px">
                  <form method="post" style="display:inline">
                    <input type="hidden" name="edit_bus" value="<?= htmlspecialchars($b['idBus'] ?? '') ?>">
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></button>
                  </form>
                  <form method="post" style="display:inline" onsubmit="return confirm('Êtes-vous sûr de supprimer ce bus ?')">
                    <input type="hidden" name="delete_bus" value="<?= htmlspecialchars($b['idBus'] ?? '') ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                  </form>
                </div></td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text2)">Aucun bus enregistré.</td></tr>
            <?php endif; ?>
          </tbody>
        </table></div>
      </div>
    </div>
  </div>

<script>
// pass PHP data into javascript for existing frontend logic
window.buses = <?= json_encode($buses, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
window.drivers = <?= json_encode($drivers, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
console.log('bus.php delivered buses count', <?= $total ?>);

// simple client-side search and filter
document.getElementById('bus-search') && document.getElementById('bus-search').addEventListener('input', function() {
  const query = this.value.toLowerCase();
  const dfilter = document.getElementById('bus-driver-filter').value;
  const rows = document.querySelectorAll('#bus-table-wrap tr[data-bus-id]');
  rows.forEach(row => {
    const matches = row.textContent.toLowerCase().includes(query);
    const driverId = row.dataset.busDriver;
    const dshow = dfilter === '' || driverId === dfilter;
    row.style.display = (matches && dshow) ? '' : 'none';
  });
});

document.getElementById('bus-driver-filter') && document.getElementById('bus-driver-filter').addEventListener('change', function() {
  const query = (document.getElementById('bus-search') || {}).value.toLowerCase() || '';
  const dfilter = this.value;
  const rows = document.querySelectorAll('#bus-table-wrap tr[data-bus-id]');
  rows.forEach(row => {
    const matches = query === '' || row.textContent.toLowerCase().includes(query);
    const driverId = row.dataset.busDriver;
    const dshow = dfilter === '' || driverId === dfilter;
    row.style.display = (matches && dshow) ? '' : 'none';
  });
});

// Auto-open modal when editing
<?php if (!empty($editBus)): ?>
document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('modal-bus').classList.add('show');
});
<?php endif; ?>
</script>
