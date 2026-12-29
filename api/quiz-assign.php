<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$payload = [];
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = [];
    }
} else {
    $payload = $_POST;
}

$idQuiz = isset($payload['idQuiz']) ? (int)$payload['idQuiz'] : 0;
$idEleves = $payload['idEleves'] ?? [];

if ($idQuiz <= 0) {
    echo json_encode(['success' => false, 'message' => 'idQuiz requis']);
    exit;
}
if (!is_array($idEleves) || empty($idEleves)) {
    echo json_encode(['success' => false, 'message' => 'idEleves requis (array)']);
    exit;
}

try {
    $inserted = 0;
    $stmt = $pdo->prepare('INSERT IGNORE INTO quiz_assignments (idQuiz, idEleve) VALUES (:idQuiz, :idEleve)');
    foreach ($idEleves as $idEleve) {
        $idEleve = (int)$idEleve;
        if ($idEleve <= 0) continue;
        $stmt->execute([':idQuiz' => $idQuiz, ':idEleve' => $idEleve]);
        $inserted += $stmt->rowCount();
    }
    echo json_encode(['success' => true, 'inserted' => $inserted], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('quiz-assign api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
