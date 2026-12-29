<?php
// Education portal page - cours list from database
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/stats.php';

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
    $stmt = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM quiz q WHERE q.idCours = c.idCours) AS nb_quiz,
        (SELECT COUNT(DISTINCT v.idEleve) FROM consultation_cours v WHERE v.idCours = c.idCours) AS lecteurs,
        (SELECT COALESCE(SUM(v.tempsConsulteMin), 0) FROM consultation_cours v WHERE v.idCours = c.idCours) AS minutes
        FROM cours c ORDER BY c.dateAjout DESC, c.idCours DESC');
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
$topEleves = [];
$classData = [];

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
        
        // Élèves les plus actifs (quiz et lecture des cours)
        $topEleves = array_slice(array_values(array_filter(eb_education_report($pdo, '2000-01-01', date('Y-m-d')),
            static fn($r) => $r['quiz_completes'] > 0 || $r['temps_min'] > 0)), 0, 10);

        // Fetch CLASS ENGAGEMENT DATA for chart
        $classDataStmt = $pdo->query("
            SELECT 
                e.classe,
                COUNT(DISTINCT e.idEleve) as total_students,
                COUNT(DISTINCT CASE WHEN qa.status = 'completed' THEN e.idEleve END) as engaged_students,
                AVG(CASE WHEN qa.status = 'completed' AND qa.total > 0 THEN (qa.score * 5.0 / qa.total) ELSE NULL END) as avg_score_5
            FROM eleve e
            LEFT JOIN quiz_assignments qa ON e.idEleve = qa.idEleve
            WHERE e.classe IS NOT NULL AND e.classe != ''
            GROUP BY e.classe
            ORDER BY e.classe ASC
        ");
        $classData = $classDataStmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log('Failed loading education stats: ' . $e->getMessage());
    }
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
        <div class="stat-num"><?= $statQuizComplets ? number_format($statAvgScore, 1, ',', '') : '—' ?></div>
        <div class="stat-label">Score moyen des quiz</div>
        <div class="stat-change">sur 5</div>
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
        <?php else: ?>
          <div class="table-wrap" style="max-height:460px;overflow:auto">
            <table>
              <thead><tr><th>Titre</th><th>Type</th><th>Description</th><th>Quiz</th><th>Lecture</th><th>Ajouté le</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($courses as $row): $idc = (int)$row['idCours']; ?>
                  <tr>
                    <td style="font-weight:600"><a href="api/cours_download.php?id=<?= $idc ?>" target="_blank" style="color:var(--accent);text-decoration:none"><?= eb_h($row['titre']) ?></a></td>
                    <td><span class="badge blue"><?= eb_h(strtoupper($row['typeContenu'])) ?></span></td>
                    <td style="font-size:.82rem;max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= eb_h(mb_substr((string)$row['description'], 0, 160)) ?></td>
                    <td><?= (int)$row['nb_quiz'] ?></td>
                    <td style="font-size:.82rem;white-space:nowrap"><?= (int)$row['lecteurs'] ?> élève(s) · <?= round($row['minutes']) ?> min</td>
                    <td style="font-size:.82rem"><?= $row['dateAjout'] ? date('d/m/Y H:i', strtotime($row['dateAjout'])) : '—' ?></td>
                    <td style="white-space:nowrap">
                      <a class="btn btn-secondary btn-sm" href="?page=education&edit=<?= $idc ?>" title="Modifier"><i class="fas fa-edit"></i></a>
                      <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce cours ?');">
                        <input type="hidden" name="delete_cours" value="<?= $idc ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Supprimer"><i class="fas fa-trash"></i></button>
                      </form>
                    </td>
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
<script>
window.topEleves = <?= eb_js($topEleves) ?>;
window.educationClassData = <?= eb_js($classData) ?>;
</script>
