<?php
// Credentials page - display and manage account credentials
require_once __DIR__ . "/../db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fetch all élèves
$eleveStmt = $pdo->query(
    "SELECT idEleve, CONCAT(prenomeleve, ' ', nomeleve) AS name, email_eleve FROM eleve ORDER BY nomeleve"
);
$eleves = $eleveStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all parents
$parentStmt = $pdo->query(
    "SELECT idparent, CONCAT(prenomparent, ' ', nomparent) AS name, email_parent FROM parent ORDER BY nomparent"
);
$parents = $parentStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all chauffeurs
$chauffeurStmt = $pdo->query(
    "SELECT idchauffeur, CONCAT(prenomchauffeur, ' ', nomchauffeur) AS name, email_chauffeur FROM chauffeur ORDER BY nomchauffeur"
);
$chauffeurs = $chauffeurStmt->fetchAll(PDO::FETCH_ASSOC);

$successMessage = null;
$newPassword = null;
if (!empty($_SESSION["flash_success"])) {
    $successMessage = $_SESSION["flash_success"];
    unset($_SESSION["flash_success"]);
}
if (!empty($_SESSION["new_password"])) {
    $newPassword = $_SESSION["new_password"];
    unset($_SESSION["new_password"]);
}
?>
<div class="content<?= (isset($currentPage) && $currentPage==="credentials") ? " active" : "" ?>" id="page-credentials">
    <?php if (!empty($successMessage)): ?>
      <div class="alert-item success" style="border-left-color:var(--success);">
        <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
      </div>
      <?php if (!empty($newPassword)): ?>
        <div class="alert-item info" style="border-left-color:var(--info);background:#e3f2fd;margin-top:10px;">
          <div style="flex:1;color:#1976d2;font-weight:600">
            Nouveau mot de passe : <code style="background:#fff;padding:4px 8px;border-radius:4px;font-family:monospace;font-weight:bold;color:#d32f2f"><?= htmlspecialchars($newPassword) ?></code>
            <button onclick="navigator.clipboard.writeText('<?= htmlspecialchars($newPassword) ?>')" style="margin-left:10px;padding:4px 8px;background:#1976d2;color:white;border:none;border-radius:4px;cursor:pointer;font-size:.85rem">Copier</button>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="section-header">
      <div><div class="section-title">Gestion des Identifiants</div><div class="section-subtitle">Affichage et réinitialisation des mots de passe</div></div>
    </div>

    <!-- Tableau Élèves -->
    <div class="card" style="margin-bottom:30px">
      <div class="section-title" style="margin-bottom:16px">Élèves (<?= count($eleves) ?>)</div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Email</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (!empty($eleves)): ?>
            <?php foreach ($eleves as $e): ?>
            <tr>
              <td style="font-weight:600"><?= htmlspecialchars($e["name"]) ?></td>
              <td style="font-size:.85rem;color:var(--text2)"><?= htmlspecialchars($e["email_eleve"] ?? "N/A") ?></td>
              <td>
                <form method="post" style="display:inline">
                  <input type="hidden" name="reset_eleve" value="<?= htmlspecialchars($e["idEleve"]) ?>">
                  <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-key"></i> Réinitialiser</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="3" style="text-align:center;color:var(--text2)">Aucun élève enregistré.</td></tr>
          <?php endif; ?>
        </tbody>
      </table></div>
    </div>

    <!-- Tableau Parents -->
    <div class="card" style="margin-bottom:30px">
      <div class="section-title" style="margin-bottom:16px">Parents (<?= count($parents) ?>)</div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Email</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (!empty($parents)): ?>
            <?php foreach ($parents as $p): ?>
            <tr>
              <td style="font-weight:600"><?= htmlspecialchars($p["name"]) ?></td>
              <td style="font-size:.85rem;color:var(--text2)"><?= htmlspecialchars($p["email_parent"] ?? "N/A") ?></td>
              <td>
                <form method="post" style="display:inline">
                  <input type="hidden" name="reset_parent" value="<?= htmlspecialchars($p["idparent"]) ?>">
                  <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-key"></i> Réinitialiser</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="3" style="text-align:center;color:var(--text2)">Aucun parent enregistré.</td></tr>
          <?php endif; ?>
        </tbody>
      </table></div>
    </div>

    <!-- Tableau Chauffeurs -->
    <div class="card">
      <div class="section-title" style="margin-bottom:16px">Chauffeurs (<?= count($chauffeurs) ?>)</div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Email</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (!empty($chauffeurs)): ?>
            <?php foreach ($chauffeurs as $c): ?>
            <tr>
              <td style="font-weight:600"><?= htmlspecialchars($c["name"]) ?></td>
              <td style="font-size:.85rem;color:var(--text2)"><?= htmlspecialchars($c["email_chauffeur"] ?? "N/A") ?></td>
              <td>
                <form method="post" style="display:inline">
                  <input type="hidden" name="reset_chauffeur" value="<?= htmlspecialchars($c["idchauffeur"]) ?>">
                  <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-key"></i> Réinitialiser</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="3" style="text-align:center;color:var(--text2)">Aucun chauffeur enregistré.</td></tr>
          <?php endif; ?>
        </tbody>
      </table></div>
    </div>

  </div>
