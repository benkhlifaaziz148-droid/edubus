<?php
require_once __DIR__ . '/db.php';

// Insert a test quiz
$testQuestionsJson = json_encode([
    'title' => 'Quiz de Test',
    'questions' => [
        [
            'type' => 'mcq',
            'question' => 'Quel est la capitale de la Tunisie ?',
            'choices' => ['Sousse', 'Tunis', 'Sfax', 'Bizerte'],
            'answer_index' => 1,
            'explanation' => 'Tunis est la capitale de la Tunisie.'
        ]
    ]
]);

try {
    // Delete any existing test quiz to avoid duplicates
    $pdo->exec("DELETE FROM quiz WHERE titre = 'Quiz de Test'");

    // Insert test quiz
    $stmt = $pdo->prepare("INSERT INTO quiz (titre, description, questions_json, status) VALUES (?, 'Quiz de test pour vérifier l\\'application', ?, 'published')");
    $stmt->execute(['Quiz de Test', $testQuestionsJson]);
    $newQuizId = $pdo->lastInsertId();

    echo "✅ Test quiz inserted with ID $newQuizId!\n";

    // Now fetch it like the mobile app would
    echo "\n📱 Testing api/quizzes.php...\n";
    $_GET['idEleve'] = 1;
    ob_start();
    include __DIR__ . '/api/quizzes.php';
    $apiOutput = ob_get_clean();
    echo "\napi/quizzes.php output:\n$apiOutput\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>