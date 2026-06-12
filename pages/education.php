<?php
// Education portal page - cours list from database
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$courses = [];
$coursesError = null;
$coursColumns = [];
$coursPkField = null;
$editCours = null;

// Flash messages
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

try {
    $stmt = $pdo->query('SELECT * FROM cours');
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Failed loading cours: ' . $e->getMessage());
    $coursesError = "Impossible de charger la liste des cours.";
}

// metadata for dynamic form/actions
try {
    $metaStmt = $pdo->query('DESCRIBE cours');
    $coursColumns = $metaStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($coursColumns as $col) {
        if (!empty($col['Key']) && $col['Key'] === 'PRI') {
            $coursPkField = $col['Field'];
            break;
        }
    }
} catch (PDOException $e) {
    error_log('Failed describing cours: ' . $e->getMessage());
}

// load course being edited if any
if ($coursPkField && !empty($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    try {
        $id = (int)$_GET['edit'];
        $stmt = $pdo->prepare("SELECT * FROM cours WHERE `$coursPkField` = :id");
        $stmt->execute([':id' => $id]);
        $editCours = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('Failed loading edit cours: ' . $e->getMessage());
    }
}

// Fetch real statistics
$statCoursDispo = 0;
$statQuizComplets = 0;
$statTauxEngag = 0;
$statAvgScore = 0;

if (isset($pdo)) {
    try {
        $statCoursDispo = $pdo->query("SELECT COUNT(*) FROM cours")->fetchColumn() ?: 0;
        
        $assignStats = $pdo->query("
            SELECT 
                COUNT(*) as total_assign, 
                SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as total_comp,
                AVG(CASE WHEN status='completed' AND total > 0 THEN (score * 5.0 / total) ELSE NULL END) as avg_score_5
            FROM quiz_assignments
        ")->fetch(PDO::FETCH_ASSOC);
        
        if ($assignStats) {
            $statQuizComplets = (int)$assignStats['total_comp'];
            if ($assignStats['total_assign'] > 0) {
                $statTauxEngag = round(($statQuizComplets / $assignStats['total_assign']) * 100);
            }
            if ($assignStats['avg_score_5'] !== null) {
                $statAvgScore = round((float)$assignStats['avg_score_5'], 1);
            }
        }
    } catch (PDOException $e) {}
}
?>
<div class="content<?= (isset($currentPage) && $currentPage==='education') ? ' active' : '' ?>" id="page-education">
    <?php if (!empty($successMessage)): ?>
      <div class="alert-item success" style="border-left-color:var(--success);margin-bottom:16px">
        <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
      </div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
      <div class="alert-item error" style="border-left-color:var(--danger);margin-bottom:16px">
        <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($errorMessage) ?></div>
      </div>
    <?php endif; ?>
    <div class="section-header">
      <div>
        <div class="section-title">Portail Éducatif</div>
        <div class="section-subtitle">Learning Analytics — Engagement sur les trajets</div>
      </div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-cours').classList.add('show')">
        <i class="fas fa-plus"></i> Ajouter Contenu
      </button>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(139,92,246,.15);color:var(--accent3)"><i class="fas fa-book-open"></i></div>
        <div class="stat-num"><?= $statCoursDispo ?></div>
        <div class="stat-label">Cours disponibles</div>
        <div class="stat-change up"><i class="fas fa-check"></i> Prêts à être partagés</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(6,182,212,.15);color:var(--accent2)"><i class="fas fa-question-circle"></i></div>
        <div class="stat-num"><?= $statQuizComplets ?></div>
        <div class="stat-label">Quiz complétés</div>
        <div class="stat-change up"><i class="fas fa-check"></i> Historique global</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.15);color:var(--success)"><i class="fas fa-percentage"></i></div>
        <div class="stat-num"><?= $statTauxEngag ?>%</div>
        <div class="stat-label">Taux d'engagement moyen</div>
        <div class="stat-change up"><i class="fas fa-info-circle"></i> Quiz finis / assignés</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(245,158,11,.15);color:var(--warning)"><i class="fas fa-star"></i></div>
        <div class="stat-num"><?= number_format($statAvgScore, 1) ?></div>
        <div class="stat-label">Score moyen des quiz</div>
        <div class="stat-change">/5 — Excellent niveau</div>
      </div>
    </div>

    <div class="grid-2" style="margin-top:20px">
      <div class="card">
        <div class="card-header">
          <div class="card-title">
            <i class="fas fa-chart-bar"></i> Engagement par classe
          </div>
        </div>
        <div class="chart-wrap"><canvas id="chartClasse"></canvas></div>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="card-title">
            <i class="fas fa-users"></i> Top élèves engagés
          </div>
        </div>
        <div id="top-eleves"></div>
      </div>
    </div>

    <div class="card" style="margin-top:24px">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-book"></i> Cours disponibles</div>
      </div>
      <div class="card-body">
        <?php if ($coursesError): ?>
          <div class="alert-item error" style="border-left-color:var(--danger);margin-bottom:10px">
            <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($coursesError) ?></div>
          </div>
        <?php elseif (empty($courses)): ?>
          <div style="padding:16px;color:var(--text2);font-size:.9rem">
            Aucun cours enregistré dans la table <code>cours</code>.
          </div>
        <?php else:
          // determine columns either from data or from metadata
          if (!empty($courses)) {
              $columns = array_keys($courses[0]);
          } elseif (!empty($coursColumns)) {
              $columns = array_map(function($c) { return $c['Field']; }, $coursColumns);
          } else {
              $columns = [];
          }
        ?>
          <div class="table-wrap" style="max-height:360px;overflow:auto">
            <table>
              <thead>
                <tr>
                  <?php foreach ($columns as $col): ?>
                    <th><?= htmlspecialchars($col) ?></th>
                  <?php endforeach; ?>
                  <?php if ($coursPkField): ?>
                    <th>Actions</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($courses as $row): ?>
                  <tr>
                    <?php foreach ($columns as $col): ?>
                      <td style="font-size:.85rem;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        <?php if ($col === 'fichier' && !empty($row[$col])): ?>
                          <a href="uploads/cours/<?= htmlspecialchars($row[$col]) ?>" target="_blank" style="color:var(--accent1);text-decoration:none">
                            <i class="fas fa-file"></i> <?= htmlspecialchars($row[$col]) ?>
                          </a>
                        <?php elseif ($col === 'dateAjout' && !empty($row[$col])): ?>
                          <?= date('d/m/Y H:i', strtotime($row[$col])) ?>
                        <?php else: ?>
                          <?= htmlspecialchars((string)($row[$col] ?? '')) ?>
                        <?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                    <?php if ($coursPkField && isset($row[$coursPkField])): ?>
                      <td style="white-space:nowrap">
                        <form method="post" style="display:inline">
                          <input type="hidden" name="edit_cours" value="<?= htmlspecialchars((string)$row[$coursPkField]) ?>">
                          <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></button>
                        </form>
                        <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce cours ?');">
                          <input type="hidden" name="delete_cours" value="<?= htmlspecialchars((string)$row[$coursPkField]) ?>">
                          <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                        </form>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

<?php if (!empty($editCours)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var overlay = document.getElementById('modal-cours');
  if (overlay) {
    overlay.classList.add('show');
  }
});
</script>
<?php endif; ?>