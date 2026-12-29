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
require_once __DIR__ . '/../includes/core.php';

$idEleve = isset($_GET['idEleve']) ? (int)$_GET['idEleve'] : 0;
$assignedOnly = isset($_GET['assignedOnly']) ? (int)$_GET['assignedOnly'] : 0;

if ($idEleve <= 0) {
    echo json_encode(['success' => false, 'message' => 'idEleve requis']);
    exit;
}

try {
    $rows = [];
    if ($assignedOnly) {
        $sql = "SELECT q.idQuiz, q.idCours, q.titre, q.description, q.questions_json, q.status, q.created_at, 
                       qa.assigned_at, qa.status AS assignment_status
                FROM quiz_assignments qa
                INNER JOIN quiz q ON q.idQuiz = qa.idQuiz
                WHERE qa.idEleve = :idEleve AND q.status = 'published'
                ORDER BY qa.assigned_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':idEleve' => $idEleve]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $sql = "SELECT q.idQuiz, q.idCours, q.titre, q.description, q.questions_json, q.status, q.created_at, 
                       qa.assigned_at, qa.status AS assignment_status, 
                       COALESCE(qa.assigned_at, q.created_at) AS effective_assigned_at
                FROM quiz q
                LEFT JOIN quiz_assignments qa ON q.idQuiz = qa.idQuiz AND qa.idEleve = :idEleve
                WHERE q.status = 'published'
                ORDER BY effective_assigned_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':idEleve' => $idEleve]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $out = [];
    foreach ($rows as $r) {
        $q = [];
        $q['idQuiz'] = (int)$r['idQuiz'];
        $q['idCours'] = $r['idCours'] ? (int)$r['idCours'] : null;
        $q['titre'] = $r['titre'] ?? '';
        $q['nomQuiz'] = $r['titre'] ?? ''; 
        $q['description'] = $r['description'] ?? '';
        $q['status'] = $r['status'] ?? 'draft';
        $q['assignment_status'] = $r['assignment_status'] ?? null;
        $q['assigned_at'] = $r['assigned_at'] ?? $r['created_at'];

        $q['questions'] = eb_quiz_questions($r['questions_json'] ?? '');
        if (!$q['questions']) {
            continue; // quiz illisible : inutile de le proposer à l'élève
        }

        $out[] = $q;
    }

    echo json_encode(['success' => true, 'quizzes' => $out], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('quizzes api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
