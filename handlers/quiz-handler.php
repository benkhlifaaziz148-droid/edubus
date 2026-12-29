<?php
// Quiz POST handler - process before any HTML output
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$redirect = 'quiz';

function quiz_redirect(string $page = 'quiz'): void {
    header('Location: ?page=' . urlencode($page));
    exit;
}

// delete quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_quiz'])) {
    $idQuiz = (int)$_POST['delete_quiz'];
    try {
        $pdo->prepare('DELETE FROM quiz_assignments WHERE idQuiz = :id')->execute([':id' => $idQuiz]);
        $stmt = $pdo->prepare('DELETE FROM quiz WHERE idQuiz = :id');
        $stmt->execute([':id' => $idQuiz]);
        $_SESSION['flash_success'] = 'Quiz supprimé avec succès.';
    } catch (PDOException $e) {
        error_log('Failed deleting quiz: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la suppression du quiz.';
    }
    quiz_redirect($redirect);
}

// publish/unpublish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_quiz_status'])) {
    $idQuiz = (int)($_POST['idQuiz'] ?? 0);
    $status = (string)($_POST['set_quiz_status'] ?? 'draft');
    if (!in_array($status, ['draft', 'published'], true)) {
        $status = 'draft';
    }
    try {
        $stmt = $pdo->prepare('UPDATE quiz SET status = :s WHERE idQuiz = :id');
        $stmt->execute([':s' => $status, ':id' => $idQuiz]);
        $_SESSION['flash_success'] = 'Statut du quiz mis à jour.';
    } catch (PDOException $e) {
        error_log('Failed updating quiz status: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la mise à jour du statut.';
    }
    quiz_redirect($redirect);
}

// assign quiz to students in a class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_quiz'])) {
    $idQuiz = (int)($_POST['idQuiz'] ?? 0);
    $classe = trim((string)($_POST['classe'] ?? ''));
    if ($idQuiz <= 0 || $classe === '') {
        $_SESSION['flash_error'] = 'Veuillez sélectionner un quiz et une classe.';
        quiz_redirect($redirect);
    }

    try {
        // Find all students in this class
        $stmtEleves = $pdo->prepare('SELECT idEleve FROM eleve WHERE classe = :c');
        $stmtEleves->execute([':c' => $classe]);
        $eleves = $stmtEleves->fetchAll(PDO::FETCH_COLUMN);

        if (empty($eleves)) {
            $_SESSION['flash_error'] = 'Aucun élève trouvé dans cette classe.';
            quiz_redirect($redirect);
        }

        $stmt = $pdo->prepare('INSERT IGNORE INTO quiz_assignments (idQuiz, idEleve) VALUES (:q, :e)');
        $inserted = 0;
        foreach ($eleves as $idEleve) {
            $idEleve = (int)$idEleve;
            if ($idEleve <= 0) continue;
            $stmt->execute([':q' => $idQuiz, ':e' => $idEleve]);
            $inserted += $stmt->rowCount();
        }
        $_SESSION['flash_success'] = $inserted > 0 ? "Quiz assigné à la classe {$classe} ({$inserted} élève(s))." : 'Aucune nouvelle assignation (déjà assigné à tous les élèves).';
    } catch (PDOException $e) {
        error_log('Failed assigning quiz: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de l\'assignation.';
    }

    quiz_redirect($redirect);
}

// unassign quiz from class or single student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unassign_quiz'])) {
    $idQuiz = (int)($_POST['idQuiz'] ?? 0);
    $classe = trim((string)($_POST['classe'] ?? ''));
    $idEleve = (int)($_POST['idEleve'] ?? 0);

    if ($idQuiz <= 0) {
        $_SESSION['flash_error'] = 'Veuillez sélectionner un quiz.';
        quiz_redirect($redirect);
    }

    try {
        if ($idEleve > 0) {
            $stmt = $pdo->prepare('DELETE FROM quiz_assignments WHERE idQuiz = :q AND idEleve = :e');
            $stmt->execute([':q' => $idQuiz, ':e' => $idEleve]);
            $_SESSION['flash_success'] = 'Assignation supprimée pour cet élève.';
        } elseif ($classe !== '') {
            $stmt = $pdo->prepare(
                'DELETE qa FROM quiz_assignments qa
                 INNER JOIN eleve e ON e.idEleve = qa.idEleve
                 WHERE qa.idQuiz = :q AND e.classe = :c'
            );
            $stmt->execute([':q' => $idQuiz, ':c' => $classe]);
            $_SESSION['flash_success'] = "Assignations supprimées pour la classe {$classe}.";
        } else {
            $_SESSION['flash_error'] = 'Sélectionnez une classe ou un élève.';
        }
    } catch (PDOException $e) {
        error_log('Failed unassigning quiz: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la suppression des assignations.';
    }

    quiz_redirect($redirect);
}

// create or update quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_quiz']) || isset($_POST['update_quiz']))) {
    $idQuiz = isset($_POST['update_quiz']) ? (int)$_POST['update_quiz'] : 0;

    $idCours = isset($_POST['idCours']) && $_POST['idCours'] !== '' ? (int)$_POST['idCours'] : null;
    $titre = trim((string)($_POST['titre'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $questionsJsonRaw = (string)($_POST['questions_json'] ?? '');
    $status = (string)($_POST['status'] ?? 'draft');

    if ($titre === '') {
        $_SESSION['flash_error'] = 'Titre du quiz requis.';
        quiz_redirect($redirect);
    }

    if (!in_array($status, ['draft', 'published'], true)) {
        $status = 'draft';
    }

    $decoded = json_decode($questionsJsonRaw, true);
    if (!is_array($decoded)) {
        $_SESSION['flash_error'] = 'Questions invalides (JSON).';
        quiz_redirect($redirect);
    }

    // normalize / minimal validation
    if (!isset($decoded['questions']) || !is_array($decoded['questions']) || count($decoded['questions']) < 1) {
        $_SESSION['flash_error'] = 'Le quiz doit contenir au moins 1 question.';
        quiz_redirect($redirect);
    }

    $clean = eb_quiz_questions($decoded);
    if (count($clean) !== count($decoded['questions'])) {
        $_SESSION['flash_error'] = 'Chaque question doit avoir un texte, au moins 2 choix et une bonne réponse.';
        quiz_redirect($redirect);
    }

    $decoded['questions'] = $clean;
    $questionsJson = json_encode($decoded, JSON_UNESCAPED_UNICODE);

    try {
        if ($idQuiz > 0) {
            $stmt = $pdo->prepare('UPDATE quiz SET idCours=:idCours, titre=:t, description=:d, questions_json=:q, status=:s WHERE idQuiz=:id');
            $stmt->execute([
                ':idCours' => $idCours,
                ':t' => $titre,
                ':d' => ($description === '' ? null : $description),
                ':q' => $questionsJson,
                ':s' => $status,
                ':id' => $idQuiz,
            ]);
            $_SESSION['flash_success'] = 'Quiz modifié avec succès.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO quiz (idCours, titre, description, questions_json, status) VALUES (:idCours,:t,:d,:q,:s)');
            $stmt->execute([
                ':idCours' => $idCours,
                ':t' => $titre,
                ':d' => ($description === '' ? null : $description),
                ':q' => $questionsJson,
                ':s' => $status,
            ]);
            $_SESSION['flash_success'] = 'Quiz ajouté avec succès.';
        }
    } catch (PDOException $e) {
        error_log('Failed saving quiz: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de l\'enregistrement du quiz.';
    }

    quiz_redirect($redirect);
}
