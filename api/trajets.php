<?php
/** Trajets du chauffeur connecté (application mobile). */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_api('GET');

$id = (int)($_GET['idChauffeur'] ?? $_GET['chauffeurId'] ?? 0);
if ($id <= 0) {
    eb_json(['success' => false, 'message' => 'idChauffeur requis'], 400);
}
try {
    $s = $pdo->prepare('SELECT idBus, numbus, immatriculation FROM bus WHERE idchauffeur = ?');
    $s->execute([$id]);
    $bus = $s->fetch() ?: null;
    $s = $pdo->prepare('SELECT t.*, b.numbus, b.immatriculation FROM trajet t JOIN bus b ON b.idBus = t.idBus
                        WHERE b.idchauffeur = ? ORDER BY (t.statut = "en_cours") DESC, t.date_trajet DESC, t.idTrajet DESC');
    $s->execute([$id]);
    $data = [];
    foreach ($s->fetchAll() as $t) {
        $wp = json_decode($t['waypoints_json'] ?? '[]', true);
        $t['waypoints'] = is_array($wp) ? $wp : [];
        $t['cours'] = json_decode($t['cours_json'] ?? '[]', true) ?: [];
        $t['busId'] = 'BUS-' . str_pad((string)$t['numbus'], 2, '0', STR_PAD_LEFT);
        unset($t['waypoints_json'], $t['cours_json']);
        $data[] = $t;
    }
    eb_json(['success' => true, 'bus' => $bus, 'data' => $data,
             'message' => $bus ? null : "Aucun bus ne vous est affecté. Contactez l'administration."]);
} catch (PDOException $e) {
    error_log('trajets api error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur base de données'], 500);
}
