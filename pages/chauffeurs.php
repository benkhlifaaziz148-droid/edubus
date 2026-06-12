<?php
// Chauffeurs page - retrieve drivers from database
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function colorFor($i) {
    $colors=['#3b82f6','#06b6d4','#8b5cf6','#10b981','#f59e0b','#ef4444','#ec4899','#84cc16','#f97316','#14b8a6'];
    return $colors[$i % count($colors)];
}
function initials($name) {
    return strtoupper(substr($name, 0, 1)) . strtoupper(substr(strrchr($name, ' ') ?: $name, 1, 1));
}

// if edit_chauffeur is in POST, redirect with get param
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_chauffeur'])) {
    $driverId = intval($_POST['edit_chauffeur']);
    header('Location: ?page=chauffeurs&edit='.$driverId);
    exit;
}

$editDriver = null;
$driverBusId = null;
if (!empty($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM chauffeur WHERE idchauffeur = :id');
    $stmt->execute([':id' => intval($_GET['edit'])]);
    $editDriver = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($editDriver) {
        $bstmt = $pdo->prepare('SELECT idBus FROM bus WHERE idchauffeur = :id LIMIT 1');
        $bstmt->execute([':id' => $editDriver['idchauffeur']]);
        $driverBusId = $bstmt->fetchColumn();
    }
}

// make list of buses for the dropdown
$busStmt = $pdo->query('SELECT idBus, numbus FROM bus ORDER BY numbus');
$buses = $busStmt->fetchAll(PDO::FETCH_ASSOC);


// handle DELETE driver
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_chauffeur'])) {
    $driverId = intval($_POST['delete_chauffeur']);
    try {
        // first, unassign from buses
        $pdo->prepare('UPDATE bus SET idchauffeur = NULL WHERE idchauffeur = :id')->execute([':id' => $driverId]);
        // then delete the driver
        $stmt = $pdo->prepare('DELETE FROM chauffeur WHERE idchauffeur = :id');
        $stmt->execute([':id' => $driverId]);
        $_SESSION['flash_success'] = 'Chauffeur supprimé avec succès !';
    } catch (PDOException $e) {
        error_log('Failed deleting chauffeur: '.$e->getMessage());
    }
    header('Location: ?page=chauffeurs');
    exit;
}

// Handler moved to handlers/chauffeurs-handler.php to process POST before HTML output

// Fetch flash messages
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

// Fetch drivers list with bus count
$driversStmt = $pdo->query(
    'SELECT c.*, COUNT(b.idBus) AS buses
     FROM chauffeur c
     LEFT JOIN bus b ON c.idchauffeur = b.idchauffeur
     GROUP BY c.idchauffeur
     ORDER BY c.nomchauffeur, c.prenomchauffeur'
);
$drivers = $driversStmt->fetchAll(PDO::FETCH_ASSOC);
$totalDrivers = count($drivers);

$editDriver = null;
$driverBusId = null;
if (!empty($_GET['edit']) && is_numeric($_GET['edit'])) {
  $stmt = $pdo->prepare('SELECT * FROM chauffeur WHERE idchauffeur = :id');
  $stmt->execute([':id' => intval($_GET['edit'])]);
  $editDriver = $stmt->fetch(PDO::FETCH_ASSOC);
  if ($editDriver) {
    $bstmt = $pdo->prepare('SELECT idBus FROM bus WHERE idchauffeur = :id LIMIT 1');
    $bstmt->execute([':id' => $editDriver['idchauffeur']]);
    $driverBusId = $bstmt->fetchColumn();
  }
}

// make list of buses for the dropdown
$busStmt = $pdo->query('SELECT idBus, numbus FROM bus ORDER BY numbus');
$buses = $busStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="content<?= (isset($currentPage) && $currentPage==='chauffeurs') ? ' active' : '' ?>" id="page-chauffeurs">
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
      <div><div class="section-title">Gestion des Chauffeurs</div><div class="section-subtitle"><?= htmlspecialchars("$totalDrivers chauffeurs actifs") ?></div></div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-chauffeur').classList.add('show')"><i class="fas fa-plus"></i> Ajouter Chauffeur</button>
    </div>
    <div class="card">
      <div style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <input class="form-control" style="max-width:260px" placeholder="Rechercher un chauffeur..." id="driver-search">
      </div>
      <div id="drivers-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px">
        <?php if (!empty($drivers)): ?>
          <?php foreach ($drivers as $i => $d): ?>
          <div class="driver-card" data-driver-id="<?= htmlspecialchars($d['idchauffeur']) ?>">
            <div class="driver-avatar" style="background:<?= htmlspecialchars(colorFor($i)) ?>22;color:<?= htmlspecialchars(colorFor($i)) ?>;border-color:<?= htmlspecialchars(colorFor($i)) ?>44"><?= htmlspecialchars(initials(($d['prenomchauffeur'] ?? '') . ' ' . ($d['nomchauffeur'] ?? ''))) ?></div>
            <div class="driver-name"><?= htmlspecialchars(($d['prenomchauffeur'] ?? '') . ' ' . ($d['nomchauffeur'] ?? '')) ?></div>
            <div class="driver-bus"><?= htmlspecialchars($d['buses'] ?? 0) ?> bus assignés</div>
            <div style="margin:10px 0;font-size:.75rem;color:var(--text3)"><?= htmlspecialchars($d['email_chauffeur'] ?? '') ?></div>
            <div style="margin:8px 0;display:flex;gap:8px;margin-top:12px">
              <form method="post" style="flex:1">
                <input type="hidden" name="edit_chauffeur" value="<?= htmlspecialchars($d['idchauffeur']) ?>">
                <button type="submit" class="btn btn-secondary btn-sm" style="width:100%"><i class="fas fa-edit"></i> Modifier</button>
              </form>
              <form method="post" onsubmit="return confirm('Êtes-vous sûr ?')">
                <input type="hidden" name="delete_chauffeur" value="<?= htmlspecialchars($d['idchauffeur']) ?>">
                <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="grid-column:1/-1;text-align:center;color:var(--text2);padding:40px">Aucun chauffeur enregistré.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

<script>
window.drivers = <?= json_encode($drivers, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
console.log('chauffeurs.php delivered drivers count', <?= $totalDrivers ?>);

// client-side search filter for drivers
document.getElementById('driver-search') && document.getElementById('driver-search').addEventListener('input', function() {
  const query = this.value.toLowerCase();
  const cards = document.querySelectorAll('.driver-card[data-driver-id]');
  cards.forEach(card => {
    const matches = card.textContent.toLowerCase().includes(query);
    card.style.display = matches ? '' : 'none';
  });
});

// Auto-open modal when editing
<?php if (!empty($editDriver)): ?>
document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('modal-chauffeur').classList.add('show');
});
<?php endif; ?>
</script>
