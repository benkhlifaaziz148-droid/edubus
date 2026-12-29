<?php
/** Notifications d'un parent : montées, descentes et résultats de quiz des 7 derniers jours. */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/presence.php';
eb_api('GET');

$idParent = (int)($_GET['idParent'] ?? 0);
if ($idParent <= 0) {
    eb_json(['success' => false, 'message' => 'idParent requis'], 400);
}
try {
    eb_presence_sync($pdo, date('Y-m-d'));
    $out = [];
    $s = $pdo->prepare("SELECT p.id, p.statut, p.dateactivation, e.prenomeleve, b.numbus FROM presence_rfid p
                        JOIN eleve e ON e.idEleve = p.idEleve LEFT JOIN bus b ON b.idBus = e.idBus
                        WHERE e.idparent = ? AND p.statut IN ('montee','descente') AND p.dateactivation >= NOW() - INTERVAL 7 DAY
                        ORDER BY p.dateactivation DESC LIMIT 100");
    $s->execute([$idParent]);
    foreach ($s->fetchAll() as $r) {
        $in = $r['statut'] === 'montee';
        $bus = $r['numbus'] !== null ? 'le bus ' . $r['numbus'] : 'le bus';
        $out[] = ['id' => 'p' . $r['id'] . $r['statut'], 'type' => $r['statut'], 'title' => $in ? 'Montée dans le bus' : 'Descente du bus',
                  'message' => $in ? "{$r['prenomeleve']} est monté(e) dans $bus" : "{$r['prenomeleve']} est descendu(e) du bus" . ($r['numbus'] !== null ? ' ' . $r['numbus'] : ''),
                  'date' => $r['dateactivation']];
    }
    $s = $pdo->prepare("SELECT qa.idAssignment, qa.score, qa.total, qa.completed_at, e.prenomeleve, q.titre FROM quiz_assignments qa
                        JOIN eleve e ON e.idEleve = qa.idEleve JOIN quiz q ON q.idQuiz = qa.idQuiz
                        WHERE e.idparent = ? AND qa.status = 'completed' AND qa.score IS NOT NULL AND qa.completed_at >= NOW() - INTERVAL 7 DAY
                        ORDER BY qa.completed_at DESC LIMIT 50");
    $s->execute([$idParent]);
    foreach ($s->fetchAll() as $r) {
        $out[] = ['id' => 'q' . $r['idAssignment'] . '-' . strtotime($r['completed_at']), 'type' => 'quiz', 'title' => 'Quiz terminé',
                  'message' => "{$r['prenomeleve']} a obtenu {$r['score']}/{$r['total']} — {$r['titre']}", 'date' => $r['completed_at']];
    }
    usort($out, static fn($a, $b) => strcmp($b['date'], $a['date']));
    eb_json(['success' => true, 'notifications' => $out]);
} catch (PDOException $e) {
    error_log('notifications api error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur base de données'], 500);
}
