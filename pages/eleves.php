<?php
// Élèves page - dynamic data from database
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../includes/presence.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function colorFor($i) {
    $colors=["#3b82f6","#06b6d4","#8b5cf6","#10b981","#f59e0b","#ef4444","#ec4899","#84cc16","#f97316","#14b8a6"];
    return $colors[$i % count($colors)];
}
function statusBadge($s) {
    $map=["active"=>["green","En route"],"late"=>["yellow","En retard"],"alert"=>["red","Alerte"],"maintenance"=>["blue","Maintenance"],"present"=>["green","Présent"],"absent"=>["red","Absent"]];
    $m=$map[$s] ?? ["blue",$s];
    return "<span class=\"badge {$m[0]}\">{$m[1]}</span>";
}

// Handler moved to handlers/eleves-handler.php to process POST before HTML output

$editEleve = null;
if (!empty($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare(
        'SELECT e.*, p.nomparent, p.prenomparent, p.tel AS parent_tel, p.email_parent, p.idparent
         FROM eleve e
         LEFT JOIN parent p ON e.idparent = p.idparent
         WHERE e.idEleve = :id'
    );
    $stmt->execute([':id' => intval($_GET['edit'])]);
    $editEleve = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handler moved to handlers/eleves-handler.php to process POST before HTML output

$stmt = $pdo->query(
    "SELECT e.*, CONCAT(p.nomparent, \" \", p.prenomparent) AS parent_name, p.email_parent, p.tel AS parent_tel, b.numbus,
            pd.heure_montee, pd.heure_descente
     FROM eleve e
     LEFT JOIN bus b ON b.idBus = e.idBus
     LEFT JOIN presence_daily pd ON pd.idEleve = e.idEleve AND pd.date_presence = CURDATE()
     LEFT JOIN parent p ON e.idparent = p.idparent
     ORDER BY e.nomeleve, e.prenomeleve"
);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalStudents = count($students);

$successMessage = null;
$errorMessage = null;
if (!empty($_SESSION["flash_success"])) {
    $successMessage = $_SESSION["flash_success"];
    unset($_SESSION["flash_success"]);
}
if (!empty($_SESSION["flash_error"])) {
    $errorMessage = $_SESSION["flash_error"];
    unset($_SESSION["flash_error"]);
}

$busStmt = $pdo->query("SELECT idBus, numbus FROM bus ORDER BY numbus");
$buses = $busStmt->fetchAll(PDO::FETCH_ASSOC);

// available rfid codes that have not yet been assigned
$rfidStmt = $pdo->query("SELECT codeRfid FROM rfid WHERE statut='actif' AND idEleve IS NULL");
$availableRfids = $rfidStmt->fetchAll(PDO::FETCH_COLUMN);

$classStmt = $pdo->query("SELECT DISTINCT classe FROM eleve WHERE classe IS NOT NULL ORDER BY classe");
$classes = $classStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<div class="content<?= (isset($currentPage) && $currentPage==="eleves") ? " active" : "" ?>" id="page-eleves">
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
      <div><div class="section-title">Gestion des Élèves</div><div class="section-subtitle"><?= htmlspecialchars("$totalStudents élèves enregistrés") ?></div></div>
      <div style="display:flex;gap:10px">
        <form method="post" enctype="multipart/form-data" id="csv-import-form" style="display:inline; margin:0; padding:0;">
          <input type="hidden" name="import_eleves_csv" value="1">
          <input type="file" name="csv_file" id="csv_file_input" accept=".csv" style="display:none" onchange="if(this.value) document.getElementById('csv-import-form').submit()">
          <button type="button" class="btn btn-secondary" title="Colonnes : nom, prenom, email, classe, naissance, nom_parent, prenom_parent, email_parent, tel" onclick="document.getElementById('csv_file_input').click()"><i class="fas fa-file-import"></i> Importer CSV</button>
        </form>
        <button class="btn btn-primary" onclick="document.getElementById('modal-eleve').classList.add('show')"><i class="fas fa-plus"></i> Ajouter Élève</button>
      </div>
    </div>
    <div class="card">
      <div style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap">
        <input class="form-control" style="max-width:260px" placeholder="Rechercher un élève..." id="eleve-search">
        <select class="form-control" style="max-width:160px" id="eleve-class-filter">
          <option value="">Toutes les classes</option>
          <?php foreach ($classes as $cl): ?>
            <option><?= htmlspecialchars($cl) ?></option>
          <?php endforeach; ?>
        </select>
        <select class="form-control" style="max-width:160px" id="eleve-bus-filter">
          <option value="">Tous les bus</option>
          <?php foreach ($buses as $b): ?>
            <option value="<?= htmlspecialchars($b["idBus"]) ?>">Bus <?= htmlspecialchars($b["numbus"]) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div id="eleves-table-wrap" data-server-rendered="1">
        <div class="table-wrap"><table>
          <thead><tr><th>Élève</th><th>Email</th><th>Classe</th><th>Bus</th><th>RFID</th><th>Parent / Contact</th><th>Aujourd'hui</th><th>Actions</th></tr></thead>
          <tbody>
            <?php if (!empty($students)) : ?>
              <?php foreach ($students as $i => $s) : ?>
              <tr data-eleve-id="<?= htmlspecialchars($s["idEleve"] ?? "") ?>" data-eleve-class="<?= htmlspecialchars($s["classe"] ?? "") ?>" data-eleve-bus="<?= htmlspecialchars($s["idBus"] ?? "") ?>">
                <td><div style="display:flex;align-items:center">
                  <div class="student-avatar" style="background:<?= htmlspecialchars(colorFor($i)) ?>22;color:<?= htmlspecialchars(colorFor($i)) ?>"><?= htmlspecialchars(mb_substr($s["prenomeleve"], 0, 1) . mb_substr($s["nomeleve"], 0, 1)) ?></div>
                  <span style="font-weight:600"><?= htmlspecialchars($s["prenomeleve"] . " " . $s["nomeleve"]) ?></span></div></td>
                <td style="font-size:.82rem"><?= htmlspecialchars($s["email_eleve"] ?? "") ?></td>
                <td><span class="badge purple"><?= htmlspecialchars($s["classe"] ?? "—") ?></span></td>
                <td><span class="badge blue"><?= htmlspecialchars($s["numbus"] !== null ? "Bus " . $s["numbus"] : "—") ?></span></td>
                <td style="font-family:monospace;font-size:.78rem;color:var(--text2)"><?= htmlspecialchars($s["rfidCode"] ?? "") ?></td>
                <td style="font-size:.82rem">
                    <?= htmlspecialchars($s["parent_name"] ?? "") ?>
                    <?php if (!empty($s["email_parent"])): ?><br><small><?= htmlspecialchars($s["email_parent"]) ?></small><?php endif; ?>
                    <?php if (!empty($s["parent_tel"])): ?><br><small><?= htmlspecialchars($s["parent_tel"]) ?></small><?php endif; ?>
                </td>
                <td><?= ['present' => statusBadge('present'), 'absent' => statusBadge('absent'), 'pending' => '<span class="badge yellow">Non badgé</span>'][eb_presence_status($s['heure_montee'], $s['heure_descente'], date('Y-m-d'))] ?></td>
                <td><div style="display:flex;gap:6px">
                  <form method="post" action="?page=eleves" style="display:inline;margin:0;padding:0">
                    <input type="hidden" name="edit_eleve" value="<?= htmlspecialchars($s["idEleve"]) ?>">
                    <button type="submit" title="Modifier cet élève" style="cursor:pointer;border:none;background:none;padding:0;margin:0" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></button>
                  </form>
                  <form method="post" action="?page=eleves" style="display:inline;margin:0;padding:0" onsubmit="return confirm('Êtes-vous sûr de supprimer cet élève ?')">
                    <input type="hidden" name="delete_eleve" value="<?= htmlspecialchars($s["idEleve"]) ?>">
                    <button type="submit" title="Supprimer cet élève" style="cursor:pointer;border:none;background:none;padding:0;margin:0" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                  </form>
                </div></td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text2)">Aucun élève enregistré.</td></tr>
            <?php endif; ?>
          </tbody>
        </table></div>
      </div>
    </div>
  </div>

<script>
function filterEleves() {
  const query = (document.getElementById("eleve-search") || {}).value.toLowerCase();
  const classFilter = (document.getElementById("eleve-class-filter") || {}).value;
  const busFilter = (document.getElementById("eleve-bus-filter") || {}).value;
  const rows = document.querySelectorAll("#eleves-table-wrap tr[data-eleve-id]");
  rows.forEach(row => {
    const txt = row.textContent.toLowerCase();
    const cl = row.dataset.eleveClass;
    const bus = row.dataset.eleveBus;
    const nameMatch = query === "" || txt.includes(query);
    const classMatch = classFilter === "" || cl === classFilter;
    const busMatch = busFilter === "" || bus === busFilter;
    row.style.display = (nameMatch && classMatch && busMatch) ? "" : "none";
  });
}

document.getElementById("eleve-search") && document.getElementById("eleve-search").addEventListener("input", filterEleves);
document.getElementById("eleve-class-filter") && document.getElementById("eleve-class-filter").addEventListener("change", filterEleves);
document.getElementById("eleve-bus-filter") && document.getElementById("eleve-bus-filter").addEventListener("change", filterEleves);

// Auto-open modal when editing
<?php if (!empty($editEleve)): ?>
document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('modal-eleve').classList.add('show');
});
<?php endif; ?>
</script>
