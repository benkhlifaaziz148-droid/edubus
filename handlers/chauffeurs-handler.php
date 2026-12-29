<?php
// Chauffeurs POST handler - process before any HTML output
require_once __DIR__ . "/../db.php";
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// if edit_chauffeur is in POST, redirect with get param
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_chauffeur'])) {
    $driverId = intval($_POST['edit_chauffeur']);
    header('Location: ?page=chauffeurs&edit='.$driverId);
    exit;
}

// handle DELETE driver
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_chauffeur'])) {
    $driverId = intval($_POST['delete_chauffeur']);
    try {
        // first, unassign from buses
        $pdo->prepare('UPDATE bus SET idchauffeur = NULL WHERE idchauffeur = :id')->execute([':id' => $driverId]);
        // then delete the driver
        $stmt = $pdo->prepare('DELETE FROM chauffeur WHERE idchauffeur = :id');
        $stmt->execute([':id' => $driverId]);
        $_SESSION['flash_success'] = 'Chauffeur supprimé avec succès !';
    } catch (PDOException $e) {
        error_log('Failed deleting chauffeur: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la suppression du chauffeur.';
    }
    header('Location: ?page=chauffeurs');
    exit;
}

// handle UPDATE driver
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_chauffeur'])) {
    $driverId = intval($_POST['update_chauffeur']);
    $prenom = $_POST['prenom'] ?? '';
    $nom = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $busChoice = ($_POST['bus'] ?? '') ?: null;

    if (trim($prenom) === '' || trim($nom) === '') {
        $_SESSION['flash_error'] = 'Prénom et nom sont obligatoires.';
        header('Location: ?page=chauffeurs');
        exit;
    }
    if ($email !== '') {
        $checkEmail = $pdo->prepare('SELECT 1 FROM chauffeur WHERE email_chauffeur = ? AND idchauffeur <> ?');
        $checkEmail->execute([$email, $driverId]);
        if ($checkEmail->fetchColumn()) {
            $_SESSION['flash_error'] = 'Cet email est déjà utilisé.';
            header('Location: ?page=chauffeurs');
            exit;
        }
    }

    try {
        $updateFields = 'prenomchauffeur = :prenom, nomchauffeur = :nom, email_chauffeur = :email';
        $params = [
            ':prenom' => $prenom,
            ':nom' => $nom,
            ':email' => $email ?: null,
            ':id' => $driverId,
        ];
        if ($password !== '') {
            $params[':pwd'] = password_hash($password, PASSWORD_DEFAULT);
            $updateFields .= ', password_chauffeur = :pwd';
        }
        $update = $pdo->prepare('UPDATE chauffeur SET ' . $updateFields . ' WHERE idchauffeur = :id');
        $pdo->beginTransaction();
        $update->execute($params);
        // clear any existing bus assignments for this driver
        $pdo->prepare('UPDATE bus SET idchauffeur = NULL WHERE idchauffeur = :id')->execute([':id' => $driverId]);

        if ($busChoice !== null) {
            $busChoice = intval($busChoice);
            $check = $pdo->prepare('SELECT 1 FROM bus WHERE idBus = :id');
            $check->execute([':id' => $busChoice]);
            if ($check->fetch()) {
                $pdo->prepare('UPDATE bus SET idchauffeur = :did WHERE idBus = :bid')
                    ->execute([':did' => $driverId, ':bid' => $busChoice]);
            }
        }
        $pdo->commit();
        $_SESSION['flash_success'] = 'Chauffeur modifié avec succès !';
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Failed updating chauffeur: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la modification du chauffeur.';
    }
    header('Location: ?page=chauffeurs');
    exit;
}

// handle form submission for adding a driver
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_chauffeur'])) {
    $prenom = $_POST['prenom'] ?? '';
    $nom = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $busChoice = ($_POST['bus'] ?? '') ?: null;

    // Validation
    if (empty($prenom) || empty($nom)) {
        $_SESSION['flash_error'] = 'Prénom et nom sont obligatoires.';
        header('Location: ?page=chauffeurs');
        exit;
    }
    if (empty($password)) {
        $_SESSION['flash_error'] = 'Le mot de passe est obligatoire.';
        header('Location: ?page=chauffeurs');
        exit;
    }
    if (!empty($email)) {
        $checkEmail = $pdo->prepare('SELECT idchauffeur FROM chauffeur WHERE email_chauffeur = :email');
        $checkEmail->execute([':email' => $email]);
        if ($checkEmail->fetchColumn()) {
            $_SESSION['flash_error'] = 'Cet email est déjà utilisé.';
            header('Location: ?page=chauffeurs');
            exit;
        }
    }

    try {
        $insert = $pdo->prepare(
            'INSERT INTO chauffeur (prenomchauffeur, nomchauffeur, email_chauffeur, password_chauffeur) 
             VALUES (:prenom, :nom, :email, :pwd)'
        );
        $insert->execute([
            ':prenom' => $prenom,
            ':nom' => $nom,
            ':email' => $email ?: null,
            ':pwd' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $driverId = $pdo->lastInsertId();
        if ($busChoice !== null) {
            $busChoice = intval($busChoice);
            $check = $pdo->prepare('SELECT 1 FROM bus WHERE idBus = :id');
            $check->execute([':id' => $busChoice]);
            if ($check->fetch()) {
                $pdo->prepare('UPDATE bus SET idchauffeur = :did WHERE idBus = :bid')
                    ->execute([':did' => $driverId, ':bid' => $busChoice]);
            }
        }
        $_SESSION['flash_success'] = 'Chauffeur ajouté avec succès !';
    } catch (PDOException $e) {
        error_log('Failed adding chauffeur: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de l\'ajout du chauffeur.';
    }

    header('Location: ?page=chauffeurs');
    exit;
}

?>
