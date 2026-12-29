<?php
/** Zones de géofencing (AJAX admin) : ajout, modification, suppression. */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';

eb_require_admin_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    eb_json(['success' => false, 'message' => 'Méthode non autorisée'], 405);
}
$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

try {
    if ($action === 'get_monuments') {
        eb_json(['success' => true, 'monuments' => $pdo->query('SELECT * FROM monument_tunisie ORDER BY nom')->fetchAll()]);
    }
    if ($action === 'add_monument' || $action === 'update_monument') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $lat = eb_coord($_POST['latitude'] ?? null, 90);
        $lng = eb_coord($_POST['longitude'] ?? null, 180);
        $rayon = eb_coord($_POST['rayon'] ?? 1.5, 100);
        if ($nom === '' || $lat === null || $lng === null || ($lat == 0.0 && $lng == 0.0)) {
            eb_json(['success' => false, 'message' => 'Nom, latitude et longitude valides sont obligatoires.'], 400);
        }
        if ($rayon === null || $rayon < 0.01) {
            eb_json(['success' => false, 'message' => 'Le rayon doit être compris entre 0,01 et 100 km.'], 400);
        }
        $values = [mb_substr($nom, 0, 255), trim((string)($_POST['gouvernorat'] ?? '')) ?: null, $lat, $lng,
                   trim((string)($_POST['description'] ?? '')) ?: null, $rayon];
        if ($action === 'add_monument') {
            $pdo->prepare('INSERT INTO monument_tunisie (nom, gouvernorat, latitude, longitude, description, rayon_detection_km) VALUES (?,?,?,?,?,?)')->execute($values);
            eb_json(['success' => true, 'message' => 'Zone ajoutée avec succès', 'id' => (int)$pdo->lastInsertId()]);
        }
        if ($id <= 0) {
            eb_json(['success' => false, 'message' => 'Zone invalide'], 400);
        }
        $values[] = $id;
        $pdo->prepare('UPDATE monument_tunisie SET nom=?, gouvernorat=?, latitude=?, longitude=?, description=?, rayon_detection_km=? WHERE id=?')->execute($values);
        eb_json(['success' => true, 'message' => 'Zone modifiée avec succès']);
    }
    if ($action === 'delete_monument') {
        $stmt = $pdo->prepare('DELETE FROM monument_tunisie WHERE id = ?');
        $stmt->execute([$id]);
        eb_json($stmt->rowCount() ? ['success' => true, 'message' => 'Zone supprimée avec succès'] : ['success' => false, 'message' => 'Zone introuvable'], $stmt->rowCount() ? 200 : 404);
    }
    eb_json(['success' => false, 'message' => 'Action inconnue'], 400);
} catch (PDOException $e) {
    error_log('Monument handler error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur base de données'], 500);
}
