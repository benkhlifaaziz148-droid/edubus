<?php
/** Injection manuelle de coordonnées, traitée comme une vraie position GPS. */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/geofencing.php';

eb_require_admin_json();
eb_api('POST');
session_write_close();
set_time_limit(400);

$in = eb_input();
$lat = eb_coord($in['latitude'] ?? $in['lat'] ?? null, 90);
$lng = eb_coord($in['longitude'] ?? $in['lng'] ?? $in['lon'] ?? null, 180);
if ($lat === null || $lng === null) {
    eb_json(['success' => false, 'message' => 'Latitude (-90 à 90) et longitude (-180 à 180) valides requises.'], 400);
}
$m = eb_find_monument($pdo, $lat, $lng);
if (!$m) {
    $near = eb_nearest_monument($pdo, $lat, $lng);
    eb_json(['success' => false, 'generated' => false, 'message' => 'Aucun monument à proximité.'
        . ($near ? sprintf(' Le plus proche est « %s », à %s km.', $near['nom'], number_format($near['distance_km'], 1, ',', ' ')) : '')]);
}
$res = eb_generate_for_monument($pdo, $m, !empty($in['force']));
eb_json($res + ['distance_km' => round($m['distance_km'], 3)]);
