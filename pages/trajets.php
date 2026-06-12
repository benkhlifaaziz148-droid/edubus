<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

// Handle edit trajet request
$editTrajet = null;
if (!empty($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM trajet WHERE idTrajet = :id");
    $stmt->execute([':id' => $editId]);
    $editTrajet = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all trajects
try {
    $stmt = $pdo->query("
        SELECT t.*, b.numbus, b.immatriculation 
        FROM trajet t 
        LEFT JOIN bus b ON t.idBus = b.idBus 
        ORDER BY t.created_at DESC
    ");
    $trajets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Failed to fetch trajects: " . $e->getMessage());
    $trajets = [];
}
?>

<div class="content<?= (isset($currentPage) && $currentPage === 'trajets') ? ' active' : '' ?>" id="page-trajets">
    <?php if ($successMessage): ?>
        <div class="alert-item success" style="border-left-color:var(--success);">
            <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <div class="alert-item error" style="border-left-color:var(--danger);">
            <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($errorMessage) ?></div>
        </div>
    <?php endif; ?>

    <div class="section-header">
        <div>
            <div class="section-title">Gestion des Trajets</div>
            <div class="section-subtitle"><?= count($trajets) ?> trajets enregistrés</div>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('modal-plan-trajet').classList.add('show')">
            <i class="fas fa-plus"></i> Planifier Nouveau Trajet
        </button>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom du Trajet</th>
                        <th>Bus</th>
                        <th>Date prévue</th>
                        <th>Distance</th>
                        <th>Points</th>
                        <th>Créé le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($trajets)): ?>
                        <?php foreach ($trajets as $t): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600"><?= htmlspecialchars($t['nomTrajet']) ?></div>
                                    <small style="color:var(--text3)"><?= htmlspecialchars($t['depart_lat'] . ', ' . $t['depart_lng']) ?> → <?= htmlspecialchars($t['arrivee_lat'] . ', ' . $t['arrivee_lng']) ?></small>
                                </td>
                                <td>
                                    <?php if ($t['idBus']): ?>
                                        <span class="badge blue">Bus <?= htmlspecialchars($t['numbus']) ?></span>
                                        <div style="font-size:.7rem;color:var(--text3)"><?= htmlspecialchars($t['immatriculation']) ?></div>
                                    <?php else: ?>
                                        <span class="badge gray">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $t['date_trajet'] ? date('d/m/Y H:i', strtotime($t['date_trajet'])) : '---' ?></td>
                                <td><?= $t['distance_km'] ? htmlspecialchars($t['distance_km']) . ' km' : '---' ?></td>
                                <td>
                                    <?php 
                                        $wps = json_decode($t['waypoints_json'] ?? '[]', true);
                                        echo count($wps) . ' intermédiaires';
                                    ?>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                                <td>
                                    <div style="display:flex;gap:6px">
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="edit_trajet" value="<?= $t['idTrajet'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </form>
                                        <a href="?page=gps&view_trajet=<?= $t['idTrajet'] ?>" class="btn btn-secondary btn-sm" title="Voir sur la carte">
                                            <i class="fas fa-map"></i>
                                        </a>
                                        <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce trajet ?')">
                                            <input type="hidden" name="delete_trajet" value="<?= $t['idTrajet'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center;color:var(--text2);padding:20px;">Aucun trajet enregistré.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Auto-open modal when editing
<?php if (!empty($editTrajet)): ?>
document.addEventListener('DOMContentLoaded', function() {
    // Pre-fill the modal with existing data
    var modal = document.getElementById('modal-plan-trajet');
    if (modal) {
        modal.classList.add('show');
        
        // Pre-fill the form
        var trajet = <?php echo json_encode($editTrajet, JSON_UNESCAPED_SLASHES); ?>;
        
        document.getElementById('trajet-nom').value = trajet.nomTrajet;
        
        var busSelect = document.getElementById('trajet-bus');
        if (busSelect && trajet.idBus) {
            for (var i = 0; i < busSelect.options.length; i++) {
                if (parseInt(busSelect.options[i].value) === parseInt(trajet.idBus)) {
                    busSelect.options[i].selected = true;
                    break;
                }
            }
        }
        
        if (trajet.date_trajet) {
            var dateObj = new Date(trajet.date_trajet);
            var localDate = dateObj.toISOString().slice(0, 16);
            document.getElementById('trajet-date').value = localDate;
        }
        
        // Wait until we're on the GPS page to apply the route
        // For now, just store it for when user goes to GPS page
    }
});
<?php endif; ?>
</script>
