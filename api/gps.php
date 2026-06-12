<?php
require __DIR__ . '/../db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    $input = $_POST;
}

$latRaw = $input['latitude'] ?? $input['lat'] ?? null;
$lngRaw = $input['longitude'] ?? $input['lng'] ?? $input['lon'] ?? null;
$speedRaw = $input['speed'] ?? $input['vitesse'] ?? null;
$busId = isset($input['busId']) ? trim((string)$input['busId']) : '';
$utc = $input['utc'] ?? null;
$sentAt = $input['sent_at'] ?? null;

$lat = is_numeric($latRaw) ? (float)$latRaw : null;
$lng = is_numeric($lngRaw) ? (float)$lngRaw : null;
$speed = is_numeric($speedRaw) ? (float)$speedRaw : null;

if (!is_finite($lat) || !is_finite($lng)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid latitude/longitude'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function parseUtcDate($utcValue) {
    if (!is_string($utcValue)) return null;
    $digits = preg_replace('/\D/', '', $utcValue);
    if (strlen($digits) < 14) return null;
    $dt = DateTime::createFromFormat('YmdHis', substr($digits, 0, 14), new DateTimeZone('UTC'));
    if (!$dt) return null;
    return $dt->format('Y-m-d H:i:s');
}

$dateHeure = null;
if (is_string($utc)) {
    $dateHeure = parseUtcDate($utc);
}
if (!$dateHeure && is_numeric($sentAt)) {
    $dateHeure = gmdate('Y-m-d H:i:s', (int)$sentAt);
}

$idBus = null;
if ($busId !== '') {
    $busNumber = null;
    if (is_numeric($busId)) {
        $busNumber = (int)$busId;
    } elseif (preg_match('/\d+/', $busId, $match)) {
        $busNumber = (int)$match[0];
    }

    if ($busNumber !== null) {
        $stmt = $pdo->prepare('SELECT idBus FROM bus WHERE numbus = ? LIMIT 1');
        $stmt->execute([$busNumber]);
        $row = $stmt->fetch();
        if ($row && isset($row['idBus'])) {
            $idBus = (int)$row['idBus'];
        }
    }

    if ($idBus === null) {
        $stmt = $pdo->prepare('SELECT idBus FROM bus WHERE immatriculation = ? LIMIT 1');
        $stmt->execute([$busId]);
        $row = $stmt->fetch();
        if ($row && isset($row['idBus'])) {
            $idBus = (int)$row['idBus'];
        }
    }
}

$stmt = $pdo->prepare(
    'INSERT INTO gps (latitude, longitude, vitesse, dateHeure, idBus)
     VALUES (:lat, :lng, :speed, :dateHeure, :idBus)'
);
$stmt->execute([
    ':lat' => $lat,
    ':lng' => $lng,
    ':speed' => $speed,
    ':dateHeure' => $dateHeure,
    ':idBus' => $idBus
]);

echo json_encode([
    'success' => true,
    'idPosition' => (int)$pdo->lastInsertId()
], JSON_UNESCAPED_UNICODE);
