<?php
// RFID pool CRUD handler
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$redirectPage = 'rfid_assignments';

function rfid_redirect(string $page): void {
    header('Location: ?page=' . urlencode($page));
    exit;
}

// Add RFID card to pool
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rfid'])) {
    $code = trim($_POST['codeRfid'] ?? '');
    if ($code === '') {
        $_SESSION['flash_error'] = 'Le code RFID est obligatoire.';
        rfid_redirect($redirectPage);
    }
    try {
        $stmt = $pdo->prepare('INSERT INTO rfid (codeRfid, statut) VALUES (:code, :statut)');
        $stmt->execute([':code' => $code, ':statut' => 'actif']);
        $_SESSION['flash_success'] = 'Carte RFID ajoutée au pool.';
    } catch (PDOException $e) {
        error_log('Failed adding rfid: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur: ce code RFID existe déjà ou est invalide.';
    }
    rfid_redirect($redirectPage);
}

// Toggle RFID status (actif/desactive)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_rfid'])) {
    $id = (int)($_POST['toggle_rfid'] ?? 0);
    $newStatus = ($_POST['new_status'] ?? '') === 'desactive' ? 'desactive' : 'actif';
    try {
        if ($newStatus === 'desactive') {
            $row = $pdo->prepare('SELECT codeRfid, idEleve FROM rfid WHERE idRfid = :id');
            $row->execute([':id' => $id]);
            $rfid = $row->fetch(PDO::FETCH_ASSOC);
            if ($rfid && $rfid['idEleve']) {
                $pdo->prepare('UPDATE eleve SET rfidCode = NULL WHERE idEleve = :eid')
                    ->execute([':eid' => $rfid['idEleve']]);
                $pdo->prepare('UPDATE rfid SET idEleve = NULL WHERE idRfid = :id')
                    ->execute([':id' => $id]);
            }
        }
        $pdo->prepare('UPDATE rfid SET statut = :s WHERE idRfid = :id')
            ->execute([':s' => $newStatus, ':id' => $id]);
        $_SESSION['flash_success'] = 'Statut RFID mis à jour.';
    } catch (PDOException $e) {
        error_log('Failed toggling rfid: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la mise à jour du statut.';
    }
    rfid_redirect($redirectPage);
}

// Delete RFID from pool (only if unassigned)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rfid'])) {
    $id = (int)($_POST['delete_rfid'] ?? 0);
    try {
        $check = $pdo->prepare('SELECT idEleve FROM rfid WHERE idRfid = :id');
        $check->execute([':id' => $id]);
        $assigned = $check->fetchColumn();
        if ($assigned) {
            $_SESSION['flash_error'] = 'Impossible de supprimer une carte RFID assignée à un élève.';
        } else {
            $pdo->prepare('DELETE FROM rfid WHERE idRfid = :id')->execute([':id' => $id]);
            $_SESSION['flash_success'] = 'Carte RFID supprimée.';
        }
    } catch (PDOException $e) {
        error_log('Failed deleting rfid: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la suppression.';
    }
    rfid_redirect($redirectPage);
}

// Unassign RFID from student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unassign_rfid'])) {
    $eleveId = (int)($_POST['unassign_rfid'] ?? 0);
    try {
        $stmt = $pdo->prepare('SELECT rfidCode FROM eleve WHERE idEleve = :id');
        $stmt->execute([':id' => $eleveId]);
        $code = $stmt->fetchColumn();
        if ($code) {
            $pdo->prepare('UPDATE eleve SET rfidCode = NULL WHERE idEleve = :id')->execute([':id' => $eleveId]);
            $pdo->prepare("UPDATE rfid SET idEleve = NULL, statut = 'actif' WHERE codeRfid = :code")
                ->execute([':code' => $code]);
            $_SESSION['flash_success'] = 'RFID désassigné avec succès.';
        } else {
            $_SESSION['flash_error'] = 'Cet élève n\'a pas de RFID assigné.';
        }
    } catch (PDOException $e) {
        error_log('Failed unassigning rfid: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la désassignation.';
    }
    rfid_redirect($redirectPage);
}

// Assign RFID to student from rfid_assignments page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_rfid'])) {
    $eleveId = (int)($_POST['eleve_id'] ?? 0);
    $code = trim($_POST['codeRfid'] ?? '');
    if ($eleveId <= 0 || $code === '') {
        $_SESSION['flash_error'] = 'Élève et code RFID requis.';
        rfid_redirect($redirectPage);
    }
    try {
        $check = $pdo->prepare("SELECT codeRfid FROM rfid WHERE codeRfid = :code AND statut = 'actif' AND idEleve IS NULL");
        $check->execute([':code' => $code]);
        if (!$check->fetchColumn()) {
            $_SESSION['flash_error'] = 'Ce RFID n\'est pas disponible.';
            rfid_redirect($redirectPage);
        }
        $oldStmt = $pdo->prepare('SELECT rfidCode FROM eleve WHERE idEleve = :id');
        $oldStmt->execute([':id' => $eleveId]);
        $oldCode = $oldStmt->fetchColumn();
        if ($oldCode) {
            $pdo->prepare("UPDATE rfid SET idEleve = NULL, statut = 'actif' WHERE codeRfid = :code")
                ->execute([':code' => $oldCode]);
        }
        $pdo->prepare('UPDATE eleve SET rfidCode = :code WHERE idEleve = :id')
            ->execute([':code' => $code, ':id' => $eleveId]);
        $pdo->prepare('UPDATE rfid SET idEleve = :eid WHERE codeRfid = :code')
            ->execute([':eid' => $eleveId, ':code' => $code]);
        $_SESSION['flash_success'] = 'RFID assigné avec succès.';
    } catch (PDOException $e) {
        error_log('Failed assigning rfid: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de l\'assignation.';
    }
    rfid_redirect($redirectPage);
}
