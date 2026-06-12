<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../db.php';

$idEleve = isset($_GET['idEleve']) ? (int)$_GET['idEleve'] : 0;

if ($idEleve <= 0) {
    echo json_encode(['success' => false, 'message' => 'idEleve requis']);
    exit;
}

try {
    $sql = "SELECT qa.idQuiz, qa.idEleve, q.titre as nomQuiz,
                   qa.score, qa.total, qa.completed_at
            FROM quiz_assignments qa
            INNER JOIN quiz q ON q.idQuiz = qa.idQuiz
            WHERE qa.idEleve = :idEleve AND qa.status = 'completed'
            ORDER BY qa.completed_at DESC, qa.assigned_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':idEleve' => $idEleve]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'history' => $rows], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('quiz_history api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
