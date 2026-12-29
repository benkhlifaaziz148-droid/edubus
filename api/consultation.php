<?php
/** Temps passé sur un cours : POST {"idEleve", "idCours", "secondes"} */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_api('POST');

$in = eb_input();
$eleve = (int)($in['idEleve'] ?? 0);
$cours = (int)($in['idCours'] ?? 0);
$sec = is_numeric($in['secondes'] ?? null) ? (int)$in['secondes'] : 0;
if ($eleve <= 0 || $cours <= 0 || $sec < 1) {
    eb_json(['success' => false, 'message' => 'idEleve, idCours et secondes requis'], 400);
}
try {
    $sec = min($sec, 3 * 3600); // application oubliée ouverte
    $s = $pdo->prepare('INSERT INTO consultation_cours (idEleve, idCours, tempsConsulteMin)
                        SELECT e.idEleve, c.idCours, ? FROM eleve e, cours c WHERE e.idEleve = ? AND c.idCours = ?');
    $s->execute([round($sec / 60, 2), $eleve, $cours]);
    if (!$s->rowCount()) {
        eb_json(['success' => false, 'message' => 'Élève ou cours introuvable'], 404);
    }
    eb_json(['success' => true]);
} catch (PDOException $e) {
    error_log('consultation api error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur base de données'], 500);
}
