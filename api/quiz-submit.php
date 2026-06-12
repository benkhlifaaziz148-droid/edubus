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

$idQuiz  = isset($payload['idQuiz'])  ? (int)$payload['idQuiz']  : 0;
$idEleve = isset($payload['idEleve']) ? (int)$payload['idEleve'] : 0;
$score   = isset($payload['score'])   ? (int)$payload['score']   : null;
$total   = isset($payload['total'])   ? (int)$payload['total']   : null;

if ($idQuiz <= 0 || $idEleve <= 0) {
    echo json_encode(['success' => false, 'message' => 'idQuiz et idEleve requis']);
    exit;
}

try {
    // Ensure score column exists on quiz_assignments (idempotent)
    try {
        $pdo->exec("ALTER TABLE quiz_assignments ADD COLUMN score INT DEFAULT NULL");
    } catch (PDOException $ignore) {
        // column already exists
    }
    try {
        $pdo->exec("ALTER TABLE quiz_assignments ADD COLUMN total INT DEFAULT NULL");
    } catch (PDOException $ignore) {
    }
    try {
        $pdo->exec("ALTER TABLE quiz_assignments ADD COLUMN completed_at DATETIME DEFAULT NULL");
    } catch (PDOException $ignore) {
    }

    // Check if assignment exists
    $stmt = $pdo->prepare('SELECT idAssignment FROM quiz_assignments WHERE idQuiz = :q AND idEleve = :e LIMIT 1');
    $stmt->execute([':q' => $idQuiz, ':e' => $idEleve]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // Update existing assignment
        $stmt = $pdo->prepare("UPDATE quiz_assignments SET status = 'completed', score = :s, total = :t, completed_at = NOW() WHERE idQuiz = :q AND idEleve = :e");
        $stmt->execute([':s' => $score, ':t' => $total, ':q' => $idQuiz, ':e' => $idEleve]);
    } else {
        // Insert new completed assignment
        $stmt = $pdo->prepare("INSERT INTO quiz_assignments (idQuiz, idEleve, status, score, total, completed_at) VALUES (:q, :e, 'completed', :s, :t, NOW())");
        $stmt->execute([':q' => $idQuiz, ':e' => $idEleve, ':s' => $score, ':t' => $total]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Résultat enregistré',
        'score'   => $score,
        'total'   => $total,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('quiz-submit api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
