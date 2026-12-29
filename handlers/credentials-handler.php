<?php
// Handler pour credentials - traité AVANT le HTML
require_once __DIR__ . "/../db.php";
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to generate random password
function generatePassword($length = 10) {
    $chars = "abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $password = "";
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

// Handle password reset for élève
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reset_eleve"])) {
    $eleveId = intval($_POST["reset_eleve"]);
    $newPassword = generatePassword();
    try {
        $update = $pdo->prepare("UPDATE eleve SET password_eleve = :pwd WHERE idEleve = :id");
        $update->execute([
            ":pwd" => password_hash($newPassword, PASSWORD_DEFAULT),
            ":id" => $eleveId,
        ]);
        $_SESSION["flash_success"] = "Mot de passe réinitialisé pour l'élève.";
        $_SESSION["new_password"] = $newPassword;
    } catch (PDOException $e) {
        error_log("Failed resetting eleve password: ".$e->getMessage());
        $_SESSION["flash_error"] = "Erreur lors de la réinitialisation du mot de passe.";
    }
    header("Location: ?page=credentials");
    exit;
}

// Handle password reset for parent
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reset_parent"])) {
    $parentId = intval($_POST["reset_parent"]);
    $newPassword = generatePassword();
    try {
        $update = $pdo->prepare("UPDATE parent SET password_parent = :pwd WHERE idparent = :id");
        $update->execute([
            ":pwd" => password_hash($newPassword, PASSWORD_DEFAULT),
            ":id" => $parentId,
        ]);
        $_SESSION["flash_success"] = "Mot de passe réinitialisé pour le parent.";
        $_SESSION["new_password"] = $newPassword;
    } catch (PDOException $e) {
        error_log("Failed resetting parent password: ".$e->getMessage());
        $_SESSION["flash_error"] = "Erreur lors de la réinitialisation du mot de passe.";
    }
    header("Location: ?page=credentials");
    exit;
}

// Handle password reset for chauffeur
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reset_chauffeur"])) {
    $chauffeurId = intval($_POST["reset_chauffeur"]);
    $newPassword = generatePassword();
    try {
        $update = $pdo->prepare("UPDATE chauffeur SET password_chauffeur = :pwd WHERE idchauffeur = :id");
        $update->execute([
            ":pwd" => password_hash($newPassword, PASSWORD_DEFAULT),
            ":id" => $chauffeurId,
        ]);
        $_SESSION["flash_success"] = "Mot de passe réinitialisé pour le chauffeur.";
        $_SESSION["new_password"] = $newPassword;
    } catch (PDOException $e) {
        error_log("Failed resetting chauffeur password: ".$e->getMessage());
        $_SESSION["flash_error"] = "Erreur lors de la réinitialisation du mot de passe.";
    }
    header("Location: ?page=credentials");
    exit;
}
?>
