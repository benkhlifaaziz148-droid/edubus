<?php
// Admin settings handler
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ?page=settings');
    exit;
}

// Update admin profile / password
if (isset($_POST['update_admin'])) {
    $adminId = (int)$_SESSION['admin_id'];
    $nom = trim($_POST['nomadmin'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';

    if ($adminId <= 0) {
        $_SESSION['flash_error'] = 'Session admin invalide. Veuillez vous reconnecter.';
        header('Location: ?page=settings');
        exit;
    }

    try {
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Adresse email invalide.';
            header('Location: ?page=settings');
            exit;
        }
        if ($password !== '' && strlen($password) < 8) {
            $_SESSION['flash_error'] = 'Le mot de passe doit contenir au moins 8 caractères.';
            header('Location: ?page=settings');
            exit;
        }
        if ($password !== '') {
            $stmt = $pdo->prepare('SELECT password FROM admin WHERE idAdmin = :id');
            $stmt->execute([':id' => $adminId]);
            $stored = $stmt->fetchColumn();
            if (!$stored || !password_verify($currentPassword, $stored)) {
                $_SESSION['flash_error'] = 'Mot de passe actuel incorrect.';
                header('Location: ?page=settings');
                exit;
            }
        }

        if ($email !== '') {
            $chk = $pdo->prepare('SELECT idAdmin FROM admin WHERE email = :email AND idAdmin != :id');
            $chk->execute([':email' => $email, ':id' => $adminId]);
            if ($chk->fetchColumn()) {
                $_SESSION['flash_error'] = 'Cet email est déjà utilisé.';
                header('Location: ?page=settings');
                exit;
            }
        }

        $fields = [];
        $params = [':id' => $adminId];
        if ($nom !== '') {
            $fields[] = 'nomadmin = :nom';
            $params[':nom'] = $nom;
        }
        if ($email !== '') {
            $fields[] = 'email = :email';
            $params[':email'] = $email;
        }
        if ($password !== '') {
            $fields[] = 'password = :pwd';
            $params[':pwd'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            $_SESSION['flash_error'] = 'Aucune modification à enregistrer.';
        } else {
            $sql = 'UPDATE admin SET ' . implode(', ', $fields) . ' WHERE idAdmin = :id';
            $pdo->prepare($sql)->execute($params);
            $_SESSION['flash_success'] = 'Profil admin mis à jour.';
            if ($nom !== '') {
                $_SESSION['admin_name'] = $nom;
            }
            if ($email !== '') {
                $_SESSION['admin_email'] = $email;
            }
        }
    } catch (PDOException $e) {
        error_log('Failed updating admin: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la mise à jour du profil.';
    }
    header('Location: ?page=settings');
    exit;
}

header('Location: ?page=settings');
exit;
