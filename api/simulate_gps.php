<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$lat = $input['lat'] ?? '';
$lon = $input['lon'] ?? '';

if (!$lat || !$lon) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Latitude et Longitude requises']);
    exit;
}

// Chemin absolu vers l'exécutable Python et le script
$python_exe = 'c:\xampp\htdocs\edubus-admin\.venv\Scripts\python.exe';
$script_path = 'c:\xampp\htdocs\edubus-admin\ai\simulateur_gps_monuments.py';

// Construction et exécution de la commande
$command = escapeshellcmd("$python_exe $script_path $lat $lon");

// Exécuter en arrière-plan sous Windows (ne pas bloquer l'UI pendant que Gemini réfléchit)
// On utilise 'start /B' pour désolidariser le processus ou pipe out vers NUL
pclose(popen("start /B " . $command . " 2>NUL >NUL", "r"));

echo json_encode([
    'success' => true, 
    'message' => 'Simulation lancée via le script Python ! La génération de cours IA est en arrière-plan (cela prend environ 60 secondes).'
]);
