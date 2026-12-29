<?php
require __DIR__ . '/db.php';

// Reset Fort de Bizerte
$stmt = $pdo->prepare("UPDATE monument_tunisie SET cours_genere = 0 WHERE id = 48");
$stmt->execute();
echo "✅ Monument reset OK !\n";

// Test API endpoint directly
$url = "http://localhost/edubus-admin/api/simulate_gps.php";
$data = json_encode(["lat" => 37.2743, "lon" => 9.8725]);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

echo "🔄 Appel de l'API en cours...\n";
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "📡 Réponse HTTP: $httpCode\n";
echo "📄 Contenu:\n";
print_r($response);
