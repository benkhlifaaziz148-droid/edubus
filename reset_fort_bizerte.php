<?php
require __DIR__ . '/db.php';
$stmt = $pdo->prepare("UPDATE monument_tunisie SET cours_genere = 0 WHERE id = 48");
$stmt->execute();
echo "✅ Fort de Bizerte (Kasbah) is ready! Now go to http://localhost/edubus-admin/?page=geofencing\n";
echo "Enter: Latitude = 37.2743, Longitude = 9.8725\n";
echo "Then click SIMULER! Your beautiful PDF will be generated!";
