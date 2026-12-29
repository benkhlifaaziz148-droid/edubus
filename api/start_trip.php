<?php
/** Démarrage / fin d'un trajet : POST {"trajetId", "idChauffeur", "action": "start"|"stop"} */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_api('POST');

$in = eb_input();
$trajet = (int)($in['trajetId'] ?? 0);
$chauffeur = (int)($in['idChauffeur'] ?? $in['chauffeurId'] ?? 0);
$stop = ($in['action'] ?? 'start') === 'stop';
if ($trajet <= 0 || $chauffeur <= 0) {
    eb_json(['success' => false, 'message' => 'trajetId et idChauffeur requis'], 400);
}
try {
    $s = $pdo->prepare('SELECT t.idTrajet, t.idBus, t.statut FROM trajet t JOIN bus b ON b.idBus = t.idBus WHERE t.idTrajet = ? AND b.idchauffeur = ?');
    $s->execute([$trajet, $chauffeur]);
    $t = $s->fetch();
    if (!$t) {
        eb_json(['success' => false, 'message' => 'Ce trajet ne vous est pas affecté.'], 403);
    }
    if ($stop) {
        if ($t['statut'] !== 'en_cours') {
            eb_json(['success' => false, 'message' => "Ce trajet n'est pas en cours."], 409);
        }
        $pdo->prepare("UPDATE trajet SET statut = 'termine', heure_fin = NOW() WHERE idTrajet = ?")->execute([$trajet]);
    } else {
        $pdo->beginTransaction();
        // Un bus ne peut suivre qu'un trajet à la fois.
        $pdo->prepare("UPDATE trajet SET statut = 'termine', heure_fin = NOW() WHERE idBus = ? AND statut = 'en_cours' AND idTrajet <> ?")->execute([$t['idBus'], $trajet]);
        $pdo->prepare("UPDATE trajet SET heure_debut = IF(statut = 'en_cours', heure_debut, NOW()), heure_fin = NULL, statut = 'en_cours' WHERE idTrajet = ?")->execute([$trajet]);
        $pdo->commit();
    }
    eb_json(['success' => true, 'statut' => $stop ? 'termine' : 'en_cours', 'message' => $stop ? 'Trajet terminé' : 'Trajet démarré']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('start_trip api error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur base de données'], 500);
}
