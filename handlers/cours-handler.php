<?php
// Cours POST handler - process before any HTML output
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();
require_once __DIR__ . '/quiz-generator-service.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cours_get_metadata(PDO $pdo): array {
    try {
        $stmt = $pdo->query('DESCRIBE cours');
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Failed describing cours in handler: ' . $e->getMessage());
        return [[], null];
    }
    $pk = null;
    foreach ($cols as $c) {
        if (!empty($c['Key']) && $c['Key'] === 'PRI') {
            $pk = $c['Field'];
            break;
        }
    }
    return [$cols, $pk];
}

// if edit_cours is in POST, redirect with get param for modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_cours'])) {
    $id = $_POST['edit_cours'];
    header('Location: ?page=education&edit=' . urlencode((string)$id));
    exit;
}

// DELETE cours
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_cours'])) {
    [$cols, $pkField] = cours_get_metadata($pdo);
    if (!$pkField) {
        $_SESSION['flash_error'] = "Impossible de déterminer la clé primaire de la table cours.";
        header('Location: ?page=education');
        exit;
    }
    $id = $_POST['delete_cours'];
    try {
        $fileStmt = $pdo->prepare("SELECT fichier FROM cours WHERE `$pkField` = :id");
        $fileStmt->execute([':id' => $id]);
        $fichier = $fileStmt->fetchColumn();
        if ($fichier) {
            $filePath = __DIR__ . '/../uploads/cours/' . basename($fichier);
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
        // Les quiz déjà passés sont conservés, simplement détachés du cours supprimé
        $pdo->prepare('UPDATE quiz SET idCours = NULL WHERE idCours = :id')->execute([':id' => $id]);
        $sql = "DELETE FROM cours WHERE `$pkField` = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_success'] = "Cours supprimé avec succès.";
    } catch (PDOException $e) {
        error_log('Failed deleting cours: ' . $e->getMessage());
        $_SESSION['flash_error'] = "Erreur lors de la suppression du cours.";
    }
    header('Location: ?page=education');
    exit;
}

// Helper function to handle file upload
function cours_handle_file_upload($fieldName, $existingFile = null) {
    $uploadDir = __DIR__ . '/../uploads/cours/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            error_log('Failed to create upload directory: ' . $uploadDir);
            return null;
        }
    }
    
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return $existingFile; // Return existing file if no new upload
    }
    
    $file = $_FILES[$fieldName];
    $allowedExts = ['pdf', 'mp3', 'mp4', 'wav', 'avi', 'mov', 'doc', 'docx', 'ppt', 'pptx'];
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        $_SESSION['flash_error'] = "Type de fichier non autorisé. Types acceptés: PDF, MP3, MP4, DOC, DOCX, PPT, PPTX";
        return null;
    }
    
    // Le contenu réel doit correspondre à un document ou un média (jamais du HTML ou un script)
    $mime = function_exists('finfo_open') ? (string)finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']) : '';
    if ($mime !== '' && preg_match('#^(text/|application/(x-httpd-php|x-dosexec|javascript))#', $mime)) {
        $_SESSION['flash_error'] = 'Le contenu du fichier ne correspond pas à son extension.';
        return null;
    }

    // Generate unique filename
    $newFilename = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . $newFilename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Delete old file if exists
        if ($existingFile && strlen($existingFile) < 200 && is_file($uploadDir . basename($existingFile))) {
            @unlink($uploadDir . basename($existingFile));
        }
        return $newFilename;
    }
    
    error_log('Failed to move uploaded file: ' . $file['name']);
    return null;
}

// UPDATE cours
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cours'])) {
    [$cols, $pkField] = cours_get_metadata($pdo);
    if (!$pkField) {
        $_SESSION['flash_error'] = "Impossible de déterminer la clé primaire de la table cours.";
        header('Location: ?page=education');
        exit;
    }
    $id = $_POST['update_cours'];
    
    // Get existing course data to preserve file if not updated
    $existingFile = null;
    try {
        $stmt = $pdo->prepare("SELECT fichier FROM cours WHERE `$pkField` = :id");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        $existingFile = $existing['fichier'] ?? null;
    } catch (PDOException $e) {
        error_log('Failed fetching existing cours: ' . $e->getMessage());
    }

    $setParts = [];
    $params = [':id' => $id];
    
    // Handle file upload
    $uploadedFile = cours_handle_file_upload('fichier', $existingFile);
    if ($uploadedFile === null && isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
        // Upload failed, but file was provided
        header('Location: ?page=education');
        exit;
    }
    
    foreach ($cols as $c) {
        $field = $c['Field'];
        if ($field === $pkField || $field === 'dateAjout' || !array_key_exists($field, $_POST) && $field !== 'fichier') {
            continue;
        }
        
        if ($field === 'fichier') {
            if ($uploadedFile !== null) {
                $setParts[] = "`$field` = :$field";
                $params[":$field"] = $uploadedFile;
            }
            // If no new file uploaded, keep existing file (don't update this field)
        } else {
            $setParts[] = "`$field` = :$field";
            $params[":$field"] = array_key_exists($field, $_POST)
                ? (($_POST[$field] === '') ? null : $_POST[$field])
                : null;
        }
    }

    if (empty($setParts)) {
        $_SESSION['flash_error'] = "Aucun champ à mettre à jour pour le cours.";
        header('Location: ?page=education');
        exit;
    }

    $sql = "UPDATE cours SET " . implode(', ', $setParts) . " WHERE `$pkField` = :id";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $_SESSION['flash_success'] = "Cours modifié avec succès.";
    } catch (PDOException $e) {
        error_log('Failed updating cours: ' . $e->getMessage());
        $_SESSION['flash_error'] = "Erreur lors de la modification du cours.";
    }
    header('Location: ?page=education');
    exit;
}

// INSERT cours
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cours'])) {
    [$cols, $pkField] = cours_get_metadata($pdo);
    if (empty($cols)) {
        $_SESSION['flash_error'] = "Impossible de récupérer les colonnes de la table cours.";
        header('Location: ?page=education');
        exit;
    }

    // Handle file upload
    $uploadedFile = cours_handle_file_upload('fichier');
    if ($uploadedFile === null) {
        $_SESSION['flash_error'] = $_SESSION['flash_error'] ?? "Fichier manquant ou trop volumineux (maximum " . ini_get('upload_max_filesize') . ").";
        header('Location: ?page=education');
        exit;
    }

    $fields = [];
    $placeholders = [];
    $params = [];

    foreach ($cols as $c) {
        $field = $c['Field'];
        $extra = $c['Extra'] ?? '';

        // skip auto-increment primary key
        if ($field === $pkField && stripos($extra, 'auto_increment') !== false) {
            continue;
        }
        
        // skip dateAjout - will use default (current_timestamp)
        if ($field === 'dateAjout') {
            continue;
        }
        
        if ($field === 'idAdmin') {
            $adminId = $_SESSION['admin_id'] ?? null;
            if ($adminId) {
                $fields[] = "`$field`";
                $placeholders[] = ":$field";
                $params[":$field"] = (int)$adminId;
            }
            continue;
        }

        $fields[] = "`$field`";
        $placeholders[] = ":$field";
        
        if ($field === 'fichier') {
            $params[":$field"] = $uploadedFile;
        } else {
            $params[":$field"] = array_key_exists($field, $_POST)
                ? (($_POST[$field] === '') ? null : $_POST[$field])
                : null;
        }
    }

    if (empty($fields)) {
        $_SESSION['flash_error'] = "Aucun champ valide pour créer un cours.";
        header('Location: ?page=education');
        exit;
    }

    $sql = "INSERT INTO cours (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $newIdCours = (int)$pdo->lastInsertId();
        
        $msgSuccess = "Cours ajouté avec succès.";

        // Attempt Automatic Quiz Generation if a file was uploaded and extension is supported
        if ($uploadedFile !== null) {
            $ext = strtolower(pathinfo($uploadedFile, PATHINFO_EXTENSION));
            $supported = ['pdf', 'txt', 'md', 'pptx'];
            if (in_array($ext, $supported, true)) {
                @set_time_limit(120); // allow more time for AI generation
                
                $genResult = generate_quiz_from_file($pdo, $newIdCours, 8);
                
                if (!empty($genResult['success']) && isset($genResult['quiz'])) {
                    $titreQuiz = "Quiz auto-généré: " . ($_POST['titre'] ?? 'Nouveau cours');
                    // Ensure valid JSON format for the DB, like the web editor does. 
                    // genResult['quiz'] is structured with 'meta', 'questions'.
                    $questionsJson = json_encode($genResult['quiz'], JSON_UNESCAPED_UNICODE);
                    
                    if ($questionsJson) {
                        $stmtQ = $pdo->prepare('INSERT INTO quiz (idCours, titre, description, questions_json, status) VALUES (:idCours, :t, :d, :q, :s)');
                        $stmtQ->execute([
                            ':idCours' => $newIdCours,
                            ':t' => $titreQuiz,
                            ':d' => 'Généré automatiquement par l\'IA lors de l\'ajout du cours.',
                            ':q' => $questionsJson,
                            ':s' => 'draft',
                        ]);
                        $msgSuccess = "Cours ajouté et Quiz auto-généré avec succès !";
                    } else {
                        $msgSuccess = "Cours ajouté, mais le format du Quiz généré était invalide.";
                    }
                } else {
                    $err = $genResult['message'] ?? 'Erreur inconnue';
                    $msgSuccess = "Cours ajouté, mais échec de la génération auto du Quiz ($err).";
                }
            }
        }
        
        $_SESSION['flash_success'] = $msgSuccess;
    } catch (PDOException $e) {
        error_log('Failed inserting cours: ' . $e->getMessage());
        $_SESSION['flash_error'] = "Erreur lors de l'ajout du cours.";
    }
    header('Location: ?page=education');
    exit;
}

?>

