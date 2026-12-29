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
    $stmt = $pdo->prepare("SELECT q.questions_json FROM quiz q, eleve e WHERE q.idQuiz = :q AND e.idEleve = :e AND q.status = 'published'");
    $stmt->execute([':q' => $idQuiz, ':e' => $idEleve]);
    $json = $stmt->fetchColumn();
    if ($json === false) {
        eb_json(['success' => false, 'message' => 'Quiz ou élève introuvable'], 404);
    }
    $questions = eb_quiz_questions($json);
    $total = count($questions);
    // Avec les réponses, la note est calculée par le serveur ; sinon elle est seulement contrôlée.
    if (isset($payload['answers']) && is_array($payload['answers'])) {
        $score = 0;
        foreach ($questions as $i => $question) {
            $given = $payload['answers'][$i] ?? null;
            if (is_numeric($given) && (int)$given === $question['answer_index']) {
                $score++;
            }
        }
    } elseif ($score === null || $score < 0 || $score > $total) {
        eb_json(['success' => false, 'message' => 'Score invalide'], 400);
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
