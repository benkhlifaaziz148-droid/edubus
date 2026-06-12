<?php
// Élèves POST handler - process before any HTML output
require_once __DIR__ . "/../db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// if edit_eleve is in POST, redirect with get param to show modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_eleve'])) {
    $eleveId = intval($_POST['edit_eleve']);
    error_log("DEBUG: edit_eleve POST received for ID: " . $eleveId);
    header('Location: ?page=eleves&edit='.$eleveId, true, 302);
    exit;
}

// handle CSV import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_eleves_csv']) && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($tmpName, 'r')) !== false) {
            // Read header
            $header = fgetcsv($handle, 1000, ",");
            // If comma parsing gives only 1 column, maybe it's semicolon separated
            if (count($header) === 1 && strpos($header[0], ';') !== false) {
                rewind($handle);
                $header = fgetcsv($handle, 1000, ";");
                $delimiter = ";";
            } else {
                $delimiter = ",";
            }
            // Normalize headers
            $hMap = [];
            foreach ($header as $idx => $colName) {
                $clean = strtolower(trim($colName));
                $hMap[$clean] = $idx;
            }
            
            $successCount = 0;
            $errorCount = 0;

            while (($data = fgetcsv($handle, 1000, $delimiter)) !== false) {
                // Find indices or default to null
                $val = function($key) use ($hMap, $data) {
                    foreach ($hMap as $k => $idx) {
                        if (strpos($k, $key) !== false && isset($data[$idx])) return trim($data[$idx]);
                    }
                    return null;
                };

                $prenom = $val('prenom');
                $nom = $val('nom');
                if (!$prenom && !$nom) { // skip empty row
                    continue; 
                }

                $email = $val('email') ?: null;
                $classe = $val('class') ?: ($val('niveau') ?: null);
                
                $nomParent = $val('nomparent') ?: ($val('parentnom') ?: ($nom ?: ''));
                $prenomParent = $val('prenomparent') ?: ($val('parentprenom') ?: '');
                $emailParent = $val('emailparent') ?: null;
                $telParent = $val('tel') ?: ($val('phone') ?: null);

                // Find or insert parent
                $parentId = null;
                if ($nomParent || $prenomParent || $emailParent) {
                    if ($emailParent) {
                        $check = $pdo->prepare("SELECT idparent FROM parent WHERE email_parent = ? LIMIT 1");
                        $check->execute([$emailParent]);
                        $parentId = $check->fetchColumn();
                    }
                    if (!$parentId) {
                        try {
                            $pstmt = $pdo->prepare("INSERT INTO parent (nomparent, prenomparent, tel, email_parent) VALUES (?, ?, ?, ?)");
                            $pstmt->execute([$nomParent, $prenomParent, $telParent, $emailParent]);
                            $parentId = $pdo->lastInsertId();
                        } catch (PDOException $e) {
                            $errorCount++;
                            continue;
                        }
                    }
                }

                // Insert student
                try {
                    $insert = $pdo->prepare("INSERT INTO eleve (prenomeleve, nomeleve, email_eleve, classe, idparent, password_eleve) VALUES (?, ?, ?, ?, ?, ?)");
                    $insert->execute([$prenom, $nom, $email, $classe, $parentId, password_hash('123456', PASSWORD_DEFAULT)]);
                    $successCount++;
                } catch (PDOException $e) {
                    $errorCount++;
                }
            }
            fclose($handle);
            
            if ($successCount > 0) {
                $_SESSION['flash_success'] = "$successCount élève(s) importé(s) avec succès." . ($errorCount > 0 ? " ($errorCount erreur(s))" : "");
            } else {
                $_SESSION['flash_error'] = "Aucun élève n'a été importé. Vérifiez le format du fichier.";
            }
        } else {
            $_SESSION['flash_error'] = "Impossible de lire le fichier.";
        }
    } else {
        $_SESSION['flash_error'] = "Erreur lors de l'upload du fichier.";
    }
    header('Location: ?page=eleves');
    exit;
}

// handle DELETE student
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_eleve"])) {
    $eleveId = intval($_POST["delete_eleve"]);
    try {
        $stmt = $pdo->prepare("DELETE FROM eleve WHERE idEleve = :id");
        $stmt->execute([":id" => $eleveId]);
        $_SESSION["flash_success"] = "Élève supprimé avec succès !";
    } catch (PDOException $e) {
        error_log("Failed deleting eleve: ".$e->getMessage());
        $_SESSION["flash_error"] = "Erreur lors de la suppression de l'élève.";
    }
    header("Location: ?page=eleves");
    exit;
}

// handle UPDATE student
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_eleve"])) {
    $eleveId = intval($_POST["update_eleve"]);
    
    // Fetch current eleve data to get parentId
    $stmt = $pdo->prepare(
        'SELECT e.*, p.idparent
         FROM eleve e
         LEFT JOIN parent p ON e.idparent = p.idparent
         WHERE e.idEleve = :id'
    );
    $stmt->execute([':id' => $eleveId]);
    $editEleve = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $prenom = $_POST["prenom"] ?? "";
    $nom = $_POST["nom"] ?? "";
    $classe = $_POST["classe"] ?? "";
    $birth = $_POST["birth"] ?? null;
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $rfid = $_POST["rfid"] ?? "";
    $bus = $_POST["bus"] ?: null;

    // parent inputs (name required to create/update)
    $parentName = trim($_POST["parent"] ?? "");
    $parentPhone = $_POST["parent_phone"] ?? "";
    $parentEmail = $_POST["parent_email"] ?? "";
    $parentPassword = $_POST["parent_password"] ?? "";
    $parentId = $editEleve['idparent'] ?? null;

    if ($email === '') {
        $email = null;
    }
    if ($parentEmail === '') {
        $parentEmail = null;
    }
    if ($rfid === '') {
        $rfid = null;
    }

    // sync parent record if necessary
    if ($parentName !== "") {
        $parts = explode(" ", $parentName, 2);
        $nomParent = $parts[0];
        $prenomParent = $parts[1] ?? "";
        if ($parentId) {
            // ensure email uniqueness: if changed email matches another parent, keep existing
            if (!empty($parentEmail)) {
                $chk = $pdo->prepare("SELECT idparent FROM parent WHERE email_parent = :email AND idparent != :id LIMIT 1");
                $chk->execute([':email'=>$parentEmail,':id'=>$parentId]);
                if ($chk->fetchColumn()) {
                    // email belongs to different parent, ignore update to email
                    $parentEmail = null;
                }
            }
            $pstmt = $pdo->prepare(
                "UPDATE parent SET nomparent = :nom, prenomparent = :prenom, tel = :tel" .
                (!empty($parentEmail) ? ", email_parent = :email" : "") .
                ($parentPassword !== '' ? ", password_parent = :pwd" : "") .
                " WHERE idparent = :id"
            );
            $pParams = [
                ':nom' => $nomParent,
                ':prenom' => $prenomParent,
                ':tel' => $parentPhone,
                ':id' => $parentId,
            ];
            if (!empty($parentEmail)) {
                $pParams[':email'] = $parentEmail;
            }
            if ($parentPassword !== '') {
                $pParams[':pwd'] = password_hash($parentPassword, PASSWORD_DEFAULT);
            }
            $pstmt->execute($pParams);
        } else {
            // before inserting, check for existing by email
            if (!empty($parentEmail)) {
                $check = $pdo->prepare("SELECT idparent FROM parent WHERE email_parent = :email LIMIT 1");
                $check->execute([":email"=>$parentEmail]);
                $existing = $check->fetchColumn();
                if ($existing) {
                    $parentId = $existing;
                }
            }
            if (!$parentId) {
                $pstmt = $pdo->prepare(
                    "INSERT INTO parent (nomparent, prenomparent, tel, email_parent, password_parent) VALUES (:nom, :prenom, :tel, :email, :pwd)"
                );
                $pstmt->execute([
                    ':nom' => $nomParent,
                    ':prenom' => $prenomParent,
                    ':tel' => $parentPhone,
                    ':email' => $parentEmail,
                    ':pwd' => $parentPassword !== '' ? password_hash($parentPassword, PASSWORD_DEFAULT) : '',
                ]);
                $parentId = $pdo->lastInsertId();
            }
        }
    }

    if ($bus !== null) {
        $bus = intval($bus);
        if ($bus === 0) {
            $bus = null;
        }
        $check = $pdo->prepare("SELECT 1 FROM bus WHERE idBus = :id");
        $check->execute([":id" => $bus]);
        if (!$check->fetch()) {
            $bus = null;
        }
    }

    // if a valid RFID was selected, remove it from the pool
    if ($rfid !== "") {
        $del = $pdo->prepare("DELETE FROM rfid WHERE codeRfid = :code");
        $del->execute([":code" => $rfid]);
    }

    try {
        $updateFields = "prenomeleve = :prenom, nomeleve = :nom, classe = :classe, datedenaissance = :birth, rfidCode = :rfid, idBus = :bus, email_eleve = :email";
        $params = [
            ":prenom" => $prenom,
            ":nom" => $nom,
            ":classe" => $classe,
            ":birth" => $birth,
            ":rfid" => $rfid,
            ":bus" => $bus,
            ":email" => $email,
            ":id" => $eleveId,
        ];
        // parent relationship handling
        if ($parentName === "") {
            $updateFields .= ", idparent = NULL";
        } elseif (!empty($parentId)) {
            $updateFields .= ", idparent = :parent";
            $params[':parent'] = $parentId;
        }
        if ($password !== "") {
            $params[":password"] = password_hash($password, PASSWORD_DEFAULT);
            $updateFields .= ", password_eleve = :password";
        }
        $update = $pdo->prepare("UPDATE eleve SET $updateFields WHERE idEleve = :id");
        $update->execute($params);
        $_SESSION["flash_success"] = "Élève modifié avec succès !";
    } catch (PDOException $e) {
        error_log("Failed updating eleve: ".$e->getMessage());
        $_SESSION["flash_error"] = "Erreur lors de la modification de l'élève.";
    }
    header("Location: ?page=eleves");
    exit;
}

// handle form submission for adding a student
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_eleve"])) {
    $prenom = $_POST["prenom"] ?? "";
    $nom = $_POST["nom"] ?? "";
    $classe = $_POST["classe"] ?? "";
    $birth = $_POST["birth"] ?? null;
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $rfid = $_POST["rfid"] ?? "";
    $bus = $_POST["bus"] ?: null;
    $parentName = trim($_POST["parent"] ?? "");
    $parentPhone = $_POST["parent_phone"] ?? "";
    $parentEmail = $_POST["parent_email"] ?? "";
    $parentPassword = $_POST["parent_password"] ?? "";

    if ($email === '') {
        $email = null;
    }
    if ($parentEmail === '') {
        $parentEmail = null;
    }
    $parentId = null;
    if ($parentName !== "") {
        $parts = explode(" ", $parentName, 2);
        $nomParent = $parts[0];
        $prenomParent = $parts[1] ?? "";
        // if email provided, try to find existing parent
        if (!empty($parentEmail)) {
            $check = $pdo->prepare("SELECT idparent FROM parent WHERE email_parent = :email LIMIT 1");
            $check->execute([":email" => $parentEmail]);
            $found = $check->fetchColumn();
            if ($found) {
                $parentId = $found;
                // optionally update contact info
                $up = $pdo->prepare(
                    "UPDATE parent SET nomparent=:nom, prenomparent=:prenom, tel=:tel" .
                    ($parentPassword !== '' ? ", password_parent=:pwd" : "") .
                    " WHERE idparent=:id"
                );
                $params = [':nom'=>$nomParent,':prenom'=>$prenomParent,':tel'=>$parentPhone,':id'=>$parentId];
                if ($parentPassword !== '') {
                    $params[':pwd'] = password_hash($parentPassword, PASSWORD_DEFAULT);
                }
                $up->execute($params);
            }
        }
        if (!$parentId) {
            $pstmt = $pdo->prepare(
                "INSERT INTO parent (nomparent, prenomparent, tel, email_parent, password_parent) VALUES (:nom, :prenom, :tel, :email, :pwd)"
            );
            $pstmt->execute([
                ":nom" => $nomParent,
                ":prenom" => $prenomParent,
                ":tel" => $parentPhone,
                ":email" => $parentEmail,
                ":pwd" => $parentPassword !== "" ? password_hash($parentPassword, PASSWORD_DEFAULT) : '',
            ]);
            $parentId = $pdo->lastInsertId();
        }
    }

    if ($bus !== null) {
        $bus = intval($bus);
        if ($bus === 0) {
            $bus = null;
        }
    }

    if ($bus !== null) {
        $check = $pdo->prepare("SELECT 1 FROM bus WHERE idBus = :id");
        $check->execute([":id" => $bus]);
        if (!$check->fetch()) {
            $bus = null;
        }
    }

    // Vérification RFID : existe et non attribué
    if ($rfid !== "") {
        $checkRfid = $pdo->prepare("SELECT codeRfid FROM rfid WHERE codeRfid = :code AND statut='actif' AND idEleve IS NULL");
        $checkRfid->execute([":code" => $rfid]);
        if (!$checkRfid->fetchColumn()) {
            $_SESSION["flash_error"] = "Le RFID sélectionné n'est pas disponible ou déjà utilisé.";
            header("Location: ?page=eleves");
            exit;
        }
        // suppression du RFID de la table
        $del = $pdo->prepare("DELETE FROM rfid WHERE codeRfid = :code");
        $del->execute([":code" => $rfid]);
    }

    try {
        $insert = $pdo->prepare(
            "INSERT INTO eleve (prenomeleve, nomeleve, classe, datedenaissance, rfidCode, idBus, idparent, email_eleve, password_eleve)
             VALUES (:prenom, :nom, :classe, :birth, :rfid,
                     (SELECT idBus FROM bus WHERE idBus = :bus),
                     :parent, :email, :pwd)"
        );
        $insert->execute([
            ":prenom" => $prenom,
            ":nom" => $nom,
            ":classe" => $classe,
            ":birth" => $birth,
            ":rfid" => $rfid,
            ":bus" => $bus,
            ":parent" => $parentId,
            ":email" => $email,
            ":pwd" => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $_SESSION["flash_success"] = "Élève ajouté avec succès !";
    } catch (PDOException $e) {
        error_log("Failed inserting eleve: ".$e->getMessage());
        $_SESSION["flash_error"] = "Erreur lors de l'ajout de l'élève.";
    }

    header("Location: ?page=eleves");
    exit;
}

?>
