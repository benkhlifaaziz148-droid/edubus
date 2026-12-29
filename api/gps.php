<?php
/** Réception d'une position GPS (Raspberry Pi avec X-Device-Key, ou page admin qui relaie MQTT). */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/gps.php';
require_once __DIR__ . '/../includes/geofencing.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    eb_require_admin_json();
    eb_json(['success' => true, 'buses' => eb_bus_positions($pdo)]);
}
eb_api('POST');
eb_require_device_or_admin();
session_write_close(); // la génération d'un cours est longue : ne pas bloquer les autres pages

$in = eb_input();
$saved = eb_save_gps($pdo, $in);
if ($saved === null) {
    eb_json(['success' => false, 'message' => 'Latitude/longitude invalides'], 400);
}

$monument = $saved['duplicate'] ? null : eb_find_monument($pdo, $saved['lat'], $saved['lng']);
$toGenerate = $monument && (int)$monument['cours_genere'] === 0;
$body = json_encode([
    'success' => true, 'idPosition' => $saved['id'], 'duplicate' => $saved['duplicate'],
    'monument' => $monument['nom'] ?? null, 'generation' => $toGenerate,
], JSON_UNESCAPED_UNICODE);

if (!$toGenerate) {
    echo $body;
    exit;
}

// Le bus reçoit sa réponse tout de suite, le cours est généré ensuite.
ignore_user_abort(true);
set_time_limit(400);
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Connection: close');
header('Content-Length: ' . strlen($body));
echo $body;
flush();
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
eb_generate_for_monument($pdo, $monument);
