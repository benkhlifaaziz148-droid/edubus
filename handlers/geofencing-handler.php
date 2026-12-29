<?php
/** Géofencing (AJAX admin) : liste des monuments et simulation GPS. */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/geofencing.php';

eb_require_admin_json();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    eb_json(['success' => false, 'message' => 'Méthode non autorisée'], 405);
}
$action = eb_input()['action'] ?? '';
if ($action === 'get_monuments') {
    eb_json(['success' => true, 'monuments' => $pdo->query('SELECT * FROM monument_tunisie ORDER BY nom')->fetchAll()]);
}
if ($action === 'simulate_gps') {
    require __DIR__ . '/../api/simulate_gps.php';
}
eb_json(['success' => false, 'message' => 'Action inconnue'], 400);
