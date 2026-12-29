<?php
// Bus POST handler - process before any HTML output
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// if edit_bus is in POST, redirect with get param
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_bus'])) {
    $busId = intval($_POST['edit_bus']);
    header('Location: ?page=bus&edit='.$busId);
    exit;
}

// handle DELETE bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_bus'])) {
    $busId = intval($_POST['delete_bus']);
    try {
        // first, unassign students from this bus
        $pdo->prepare('UPDATE eleve SET idBus = NULL WHERE idBus = :id')->execute([':id' => $busId]);
        // then delete the bus
        $stmt = $pdo->prepare('DELETE FROM bus WHERE idBus = :id');
        $stmt->execute([':id' => $busId]);
        $_SESSION['flash_success'] = 'Bus supprimé avec succès !';
    } catch (PDOException $e) {
        error_log('Failed deleting bus: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la suppression du bus.';
    }
    header('Location: ?page=bus');
    exit;
}

// handle UPDATE bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_bus'])) {
    $busId = intval($_POST['update_bus']);
    $numbus = intval($_POST['numbus'] ?? 0);
    $immat = $_POST['immatriculation'] ?? '';
    $capacite = intval($_POST['capacite'] ?? 45);
    $modele = $_POST['modele'] ?? '';
    $driver = ($_POST['driver'] ?? '') ?: null;
    if ($numbus <= 0 || trim($immat) === '' || $capacite <= 0) {
        $_SESSION['flash_error'] = 'Numéro, immatriculation et capacité valides sont obligatoires.';
        header('Location: ?page=bus');
        exit;
    }

    if ($driver !== null) {
        $driver = intval($driver);
        $check = $pdo->prepare('SELECT 1 FROM chauffeur WHERE idchauffeur = :id');
        $check->execute([':id' => $driver]);
        if (!$check->fetch()) {
            $driver = null;
        }
    }

    try {
        if ($driver !== null) { // un chauffeur ne conduit qu'un seul bus
            $pdo->prepare('UPDATE bus SET idchauffeur = NULL WHERE idchauffeur = ?')->execute([$driver]);
        }
        $update = $pdo->prepare(
            'UPDATE bus SET numbus = :num, immatriculation = :immat, capacite = :cap, modele = :mod, idchauffeur = :driver WHERE idBus = :id'
        );
        $update->execute([
            ':num' => $numbus,
            ':immat' => $immat,
            ':cap' => $capacite,
            ':mod' => $modele,
            ':driver' => $driver,
            ':id' => $busId,
        ]);
        $_SESSION['flash_success'] = 'Bus modifié avec succès !';
    } catch (PDOException $e) {
        error_log('Failed updating bus: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la modification du bus.';
    }
    header('Location: ?page=bus');
    exit;
}

// handle form submission for adding a bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_bus'])) {
    $numbus = intval($_POST['numbus'] ?? 0);
    $immat = $_POST['immatriculation'] ?? '';
    $capacite = intval($_POST['capacite'] ?? 45);
    $modele = $_POST['modele'] ?? '';
    $driver = ($_POST['driver'] ?? '') ?: null;
    if ($numbus <= 0 || trim($immat) === '' || $capacite <= 0) {
        $_SESSION['flash_error'] = 'Numéro, immatriculation et capacité valides sont obligatoires.';
        header('Location: ?page=bus');
        exit;
    }

    // verify driver exists, otherwise null
    if ($driver !== null) {
        $driver = intval($driver);
        $check = $pdo->prepare('SELECT 1 FROM chauffeur WHERE idchauffeur = :id');
        $check->execute([':id' => $driver]);
        if (!$check->fetch()) {
            $driver = null;
        }
    }

    try {
        if ($driver !== null) { // un chauffeur ne conduit qu'un seul bus
            $pdo->prepare('UPDATE bus SET idchauffeur = NULL WHERE idchauffeur = ?')->execute([$driver]);
        }
        $insert = $pdo->prepare(
            'INSERT INTO bus (numbus, immatriculation, capacite, modele, idchauffeur) 
             VALUES (:num, :immat, :cap, :mod, :driver)'
        );
        $insert->execute([
            ':num' => $numbus,
            ':immat' => $immat,
            ':cap' => $capacite,
            ':mod' => $modele,
            ':driver' => $driver,
        ]);
        $_SESSION['flash_success'] = 'Bus ajouté avec succès !';
    } catch (PDOException $e) {
        error_log('Failed adding bus: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de l\'ajout du bus.';
    }

    header('Location: ?page=bus');
    exit;
}

?>
