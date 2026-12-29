<?php
require __DIR__ . '/db.php';

$stmt = $pdo->prepare("UPDATE monument_tunisie SET cours_genere = 0 WHERE id = 48");
$stmt->execute();

$stmt = $pdo->prepare("SELECT id, nom, cours_genere FROM monument_tunisie WHERE id = 48");
$stmt->execute();
$monument = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Monument: {$monument['nom']} (ID: {$monument['id']}), cours_genere = {$monument['cours_genere']}\n";
