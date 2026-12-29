<?php
require __DIR__ . '/db.php';

$lat = 37.27430000;
$lon = 9.87250000;

echo "Testing with Lat: $lat, Lon: $lon\n";

function distance_haversine($lon1, $lat1, $lon2, $lat2) {
    $lon1 = deg2rad($lon1);
    $lat1 = deg2rad($lat1);
    $lon2 = deg2rad($lon2);
    $lat2 = deg2rad($lat2);
    $dlon = $lon2 - $lon1;
    $dlat = $lat2 - $lat1;
    $a = sin($dlat/2)**2 + cos($lat1) * cos($lat2) * sin($dlon/2)**2;
    $c = 2 * asin(sqrt($a));
    $r = 6371;
    return $c * $r;
}

$stmt = $pdo->prepare("SELECT id, nom, latitude, longitude, rayon_detection_km, cours_genere FROM monument_tunisie");
$stmt->execute();
$monuments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$foundMonument = null;
foreach ($monuments as $m) {
    $dist = distance_haversine((float)$lon, (float)$lat, (float)$m['longitude'], (float)$m['latitude']);
    echo "Checking {$m['nom']}: distance = " . round($dist, 4) . " km (max: {$m['rayon_detection_km']} km), cours_genere = {$m['cours_genere']}\n";
    if ($dist <= (float)$m['rayon_detection_km']) {
        if ($m['cours_genere'] == 0) {
            $foundMonument = $m;
            echo "✅ MONUMENT TROUVÉ: {$m['nom']} (ID: {$m['id']})\n";
            break;
        } else {
            echo "⚠️ {$m['nom']} est proche, mais cours déjà généré (cours_genere = 1)\n";
        }
    }
}

if (!$foundMonument) {
    echo "\n❌ Aucun monument à proximité avec cours non généré !\n";
} else {
    echo "\n✅ Tout est bon ! Génération possible pour {$foundMonument['nom']} !\n";
}
