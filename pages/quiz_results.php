<?php
require_once __DIR__ . '/../db.php';

// Fetch all completed quiz results with student + quiz info
$results = [];
$stats = ['total' => 0, 'passed' => 0, 'failed' => 0, 'avg' => 0];

try {
    $sql = "SELECT qa.idAssignment, qa.idQuiz, qa.idEleve, qa.score, qa.total,
                   qa.completed_at, qa.status,
                   q.titre AS quiz_titre,
                   e.nomeleve, e.prenomeleve, e.classe,
                   p.nomparent, p.prenomparent
            FROM quiz_assignments qa
            INNER JOIN quiz q ON q.idQuiz = qa.idQuiz
            INNER JOIN eleve e ON e.idEleve = qa.idEleve
            LEFT JOIN parent p ON p.idparent = e.idparent
            WHERE qa.status = 'completed' AND qa.score IS NOT NULL
            ORDER BY qa.completed_at DESC";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stats['total'] = count($results);
    $sumPct = 0;
    foreach ($results as $r) {
        $pct = $r['total'] > 0 ? round(($r['score'] / $r['total']) * 100) : 0;
        $sumPct += $pct;
        if ($pct >= 50) {
            $stats['passed']++;
        } else {
            $stats['failed']++;
        }
    }
    $stats['avg'] = $stats['total'] > 0 ? round($sumPct / $stats['total']) : 0;
} catch (PDOException $e) {
    error_log('quiz_results page error: ' . $e->getMessage());
}

function h2(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>

<div class="content<?= (isset($currentPage) && $currentPage==='quiz_results') ? ' active' : '' ?>" id="page-quiz_results">
  <div class="section-header">
    <div>
      <div class="section-title">Résultats Quiz</div>
      <div class="section-subtitle">Scores des élèves sur les quiz complétés</div>
    </div>
  </div>

  <div class="mini-stats">
    <div class="mini-stat">
      <div class="mini-stat-val" style="color:var(--accent)"><?= $stats['total'] ?></div>
      <div class="mini-stat-label">Total résultats</div>
    </div>
    <div class="mini-stat">
      <div class="mini-stat-val" style="color:var(--success)"><?= $stats['passed'] ?></div>
      <div class="mini-stat-label">Réussis (≥50%)</div>
    </div>
    <div class="mini-stat">
      <div class="mini-stat-val" style="color:var(--danger)"><?= $stats['failed'] ?></div>
      <div class="mini-stat-label">Échoués (&lt;50%)</div>
    </div>
    <div class="mini-stat">
      <div class="mini-stat-val" style="color:var(--warning)"><?= $stats['avg'] ?>%</div>
      <div class="mini-stat-label">Moyenne générale</div>
    </div>
  </div>

  <div class="card">
    <div style="overflow-x:auto">
      <table class="table">
        <thead>
          <tr>
            <th>Élève</th>
            <th>Classe</th>
            <th>Parent</th>
            <th>Quiz</th>
            <th>Score</th>
            <th>Pourcentage</th>
            <th>Date</th>
            <th>Statut</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($results)): ?>
            <tr>
              <td colspan="8" style="text-align:center;padding:32px;color:var(--text3)">
                <i class="fas fa-clipboard-list" style="font-size:2rem;margin-bottom:8px;display:block"></i>
                Aucun résultat de quiz pour le moment
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($results as $r):
              $pct = $r['total'] > 0 ? round(($r['score'] / $r['total']) * 100) : 0;
              $passed = $pct >= 50;
              $parentName = trim(($r['prenomparent'] ?? '') . ' ' . ($r['nomparent'] ?? ''));
            ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:8px">
                    <div style="width:32px;height:32px;border-radius:8px;background:rgba(59,130,246,.15);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:600;color:var(--accent)">
                      <?= h2(mb_substr($r['prenomeleve'] ?? '', 0, 1) . mb_substr($r['nomeleve'] ?? '', 0, 1)) ?>
                    </div>
                    <div>
                      <div style="font-weight:600;font-size:.85rem"><?= h2(($r['prenomeleve'] ?? '') . ' ' . ($r['nomeleve'] ?? '')) ?></div>
                    </div>
                  </div>
                </td>
                <td><?= h2($r['classe'] ?? '—') ?></td>
                <td><?= $parentName ? h2($parentName) : '<span style="color:var(--text3)">—</span>' ?></td>
                <td style="font-weight:500"><?= h2($r['quiz_titre'] ?? '') ?></td>
                <td>
                  <span style="font-weight:600"><?= (int)$r['score'] ?></span>
                  <span style="color:var(--text3)">/ <?= (int)$r['total'] ?></span>
                </td>
                <td>
                  <div style="display:flex;align-items:center;gap:8px">
                    <div style="flex:1;max-width:80px;height:6px;border-radius:3px;background:rgba(255,255,255,.08);overflow:hidden">
                      <div style="height:100%;width:<?= $pct ?>%;border-radius:3px;background:<?= $passed ? 'var(--success)' : 'var(--danger)' ?>"></div>
                    </div>
                    <span style="font-weight:600;color:<?= $passed ? 'var(--success)' : 'var(--danger)' ?>"><?= $pct ?>%</span>
                  </div>
                </td>
                <td style="color:var(--text3);font-size:.82rem"><?= $r['completed_at'] ? date('d/m/Y H:i', strtotime($r['completed_at'])) : '—' ?></td>
                <td>
                  <?php if ($passed): ?>
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;background:rgba(16,185,129,.12);color:var(--success)">
                      <i class="fas fa-check-circle"></i> Réussi
                    </span>
                  <?php else: ?>
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;background:rgba(239,68,68,.12);color:var(--danger)">
                      <i class="fas fa-times-circle"></i> Échoué
                    </span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
