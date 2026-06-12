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
$assignedOnly = isset($_GET['assignedOnly']) ? (int)$_GET['assignedOnly'] : 1;

if ($idEleve <= 0) {
    echo json_encode(['success' => false, 'message' => 'idEleve requis']);
    exit;
}

try {
    if ($assignedOnly) {
        $sql = "SELECT q.idQuiz, q.idCours, q.titre, q.description, q.questions_json, q.status, qa.assigned_at, qa.status AS assignment_status
                FROM quiz_assignments qa
                INNER JOIN quiz q ON q.idQuiz = qa.idQuiz
                WHERE qa.idEleve = :idEleve AND q.status = 'published'
                ORDER BY qa.assigned_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':idEleve' => $idEleve]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $sql = "SELECT q.idQuiz, q.idCours, q.titre, q.description, q.questions_json, q.status, q.created_at
                FROM quiz q
                WHERE q.status = 'published'
                ORDER BY q.created_at DESC";
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // decode questions_json to structured output
    $out = [];
    foreach ($rows as $r) {
        $q = $r;
        $decoded = json_decode($r['questions_json'] ?? '', true);
        if (is_array($decoded)) {
            $q['questions'] = $decoded;
        } else {
            $q['questions'] = null;
        }
        unset($q['questions_json']);
        $out[] = $q;
    }

    echo json_encode(['success' => true, 'quizzes' => $out], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('quizzes api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
