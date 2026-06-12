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

$idParent = isset($_GET['idParent']) ? (int)$_GET['idParent'] : 0;

if ($idParent <= 0) {
    echo json_encode(['success' => false, 'message' => 'idParent requis']);
    exit;
}

try {
    // Get all children of this parent with their completed quiz scores
    $sql = "SELECT e.idEleve, e.nomeleve, e.prenomeleve, e.classe,
                   qa.idQuiz, q.titre AS nomQuiz,
                   qa.score, qa.total, qa.completed_at
            FROM eleve e
            INNER JOIN quiz_assignments qa ON qa.idEleve = e.idEleve
            INNER JOIN quiz q ON q.idQuiz = qa.idQuiz
            WHERE e.idparent = :idParent AND qa.status = 'completed' AND qa.score IS NOT NULL
            ORDER BY e.prenomeleve ASC, qa.completed_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':idParent' => $idParent]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group by child
    $children = [];
    foreach ($rows as $r) {
        $id = (int)$r['idEleve'];
        if (!isset($children[$id])) {
            $children[$id] = [
                'idEleve'     => $id,
                'nom'         => $r['nomeleve'],
                'prenom'      => $r['prenomeleve'],
                'classe'      => $r['classe'],
                'results'     => [],
            ];
        }
        $children[$id]['results'][] = [
            'idQuiz'       => (int)$r['idQuiz'],
            'nomQuiz'      => $r['nomQuiz'],
            'score'        => (int)$r['score'],
            'total'        => (int)$r['total'],
            'completed_at' => $r['completed_at'],
        ];
    }

    echo json_encode([
        'success'  => true,
        'children' => array_values($children),
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('parent_quiz_results api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
