<?php
// Élèves : traitement des formulaires avant tout affichage HTML
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

/** Erreur dont le message peut être montré à l'administrateur. */
class EleveException extends RuntimeException {}

function eleves_redirect(string $extra = ''): void {
    header('Location: ?page=eleves' . $extra);
    exit;
}

function eleves_random_password(): string {
    return substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 10);
}

/** Libellé d'une erreur d'unicité MySQL. */
function eleves_db_error(PDOException $e): string {
    if (($e->errorInfo[1] ?? 0) == 1062) {
        if (stripos($e->getMessage(), 'email_parent') !== false) {
            return "L'email du parent est déjà utilisé.";
        }
        if (stripos($e->getMessage(), 'email') !== false) {
            return "L'email de l'élève est déjà utilisé.";
        }
        return 'Cette carte RFID est déjà utilisée.';
    }
    error_log('eleves handler: ' . $e->getMessage());
    return "Erreur lors de l'enregistrement.";
}

/** Crée ou met à jour le parent ; retourne son id, ou null si aucun nom n'est donné. */
function eleves_save_parent(PDO $pdo, array $in, ?int $current): ?int {
    $name = trim(preg_replace('/\s+/', ' ', (string)($in['parent'] ?? '')));
    if ($name === '') {
        return null;
    }
    [$nom, $prenom] = array_pad(explode(' ', $name, 2), 2, '');
    $tel = trim((string)($in['parent_phone'] ?? '')) ?: null;
    $email = trim((string)($in['parent_email'] ?? '')) ?: null;
    $pwd = (string)($in['parent_password'] ?? '');
    if ($email !== null) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new EleveException("L'email du parent est invalide.");
        }
        $s = $pdo->prepare('SELECT idparent FROM parent WHERE email_parent = ?');
        $s->execute([$email]);
        $owner = $s->fetchColumn();
        if ($owner && (int)$owner !== $current) {
            // Email d'un parent existant : l'élève lui est rattaché (frères et sœurs), sans modifier sa fiche.
            return (int)$owner;
        }
    }
    if ($current) {
        $pdo->prepare('UPDATE parent SET nomparent=?, prenomparent=?, tel=?, email_parent=COALESCE(?, email_parent) WHERE idparent=?')
            ->execute([$nom, $prenom, $tel, $email, $current]);
        if ($pwd !== '') {
            $pdo->prepare('UPDATE parent SET password_parent=? WHERE idparent=?')->execute([password_hash($pwd, PASSWORD_DEFAULT), $current]);
        }
        return $current;
    }
    // Sans mot de passe saisi, le compte reste inutilisable jusqu'à sa réinitialisation (page Identifiants).
    $pdo->prepare('INSERT INTO parent (nomparent, prenomparent, tel, email_parent, password_parent) VALUES (?,?,?,?,?)')
        ->execute([$nom, $prenom, $tel, $email, password_hash($pwd !== '' ? $pwd : eleves_random_password(), PASSWORD_DEFAULT)]);
    return (int)$pdo->lastInsertId();
}

function eleves_import_csv(PDO $pdo, string $path): array {
    $raw = (string)file_get_contents($path);
    if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
        $raw = substr($raw, 3);
    }
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252'); // CSV enregistré par Excel
    }
    if (trim($raw) === '') {
        throw new EleveException('Le fichier est vide.');
    }
    $h = fopen('php://temp', 'r+');
    fwrite($h, $raw);
    rewind($h);
    $first = (string)strtok($raw, "\n");
    $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    $aliases = [
        'prenom' => ['prenom', 'prenomeleve'], 'nom' => ['nom', 'nomeleve'], 'email' => ['email', 'emaileleve'],
        'classe' => ['classe', 'class', 'niveau'], 'nomparent' => ['nomparent', 'parentnom'],
        'prenomparent' => ['prenomparent', 'parentprenom'], 'emailparent' => ['emailparent', 'parentemail'],
        'tel' => ['tel', 'telephone', 'telparent', 'telephoneparent', 'phone'],
        'naissance' => ['naissance', 'datenaissance', 'datedenaissance'],
    ];
    $cols = [];
    foreach (fgetcsv($h, 0, $sep) ?: [] as $i => $c) {
        $c = strtr(mb_strtolower((string)$c, 'UTF-8'), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c']);
        $c = preg_replace('/[^a-z]/', '', $c);
        foreach ($aliases as $key => $names) {
            if (in_array($c, $names, true)) {
                $cols[$key] = $cols[$key] ?? $i;
            }
        }
    }
    if (!isset($cols['nom'], $cols['prenom'])) {
        throw new EleveException('Colonnes « nom » et « prenom » introuvables dans la première ligne.');
    }
    $ok = 0;
    $errors = [];
    $line = 1;
    while (($data = fgetcsv($h, 0, $sep)) !== false) {
        $line++;
        $v = static fn(string $k) => isset($cols[$k]) ? trim((string)($data[$cols[$k]] ?? '')) : '';
        if ($v('nom') === '' && $v('prenom') === '') {
            continue;
        }
        try {
            if ($v('nom') === '' || $v('prenom') === '') {
                throw new EleveException('nom ou prénom manquant');
            }
            if ($v('email') !== '' && !filter_var($v('email'), FILTER_VALIDATE_EMAIL)) {
                throw new EleveException("email de l'élève invalide");
            }
            $birth = null;
            if ($v('naissance') !== '') {
                $d = DateTime::createFromFormat('!Y-m-d', $v('naissance')) ?: DateTime::createFromFormat('!d/m/Y', $v('naissance'));
                $birth = $d ? $d->format('Y-m-d') : null;
            }
            $pdo->beginTransaction();
            $parent = null;
            if ($v('nomparent') . $v('prenomparent') . $v('emailparent') !== '') {
                $pnom = $v('nomparent') ?: $v('nom');
                if ($v('emailparent') === '') { // sans email, on retrouve le parent par nom + téléphone
                    $s = $pdo->prepare('SELECT idparent FROM parent WHERE nomparent = ? AND prenomparent = ? AND tel <=> ? LIMIT 1');
                    $s->execute([$pnom, $v('prenomparent'), $v('tel') ?: null]);
                    $parent = $s->fetchColumn() ?: null;
                }
                $parent = $parent ? (int)$parent : eleves_save_parent($pdo, [
                    'parent' => str_replace(' ', '-', $pnom) . ' ' . $v('prenomparent'), 'parent_phone' => $v('tel'), 'parent_email' => $v('emailparent'),
                ], null);
            }
            $pdo->prepare('INSERT INTO eleve (prenomeleve, nomeleve, email_eleve, classe, datedenaissance, idparent, password_eleve) VALUES (?,?,?,?,?,?,?)')
                ->execute([$v('prenom'), $v('nom'), $v('email') ?: null, $v('classe') ?: null, $birth, $parent, password_hash(eleves_random_password(), PASSWORD_DEFAULT)]);
            $pdo->commit();
            $ok++;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "ligne $line : " . ($e instanceof PDOException ? eleves_db_error($e) : $e->getMessage());
        }
    }
    return [$ok, $errors];
}

if (isset($_POST['edit_eleve'])) {
    eleves_redirect('&edit=' . (int)$_POST['edit_eleve']);
}

if (isset($_POST['import_eleves_csv'])) {
    try {
        if (($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new EleveException("Erreur lors de l'envoi du fichier.");
        }
        [$ok, $errors] = eleves_import_csv($pdo, $_FILES['csv_file']['tmp_name']);
        if ($ok) {
            $_SESSION['flash_success'] = "$ok élève(s) importé(s). Générez leurs mots de passe dans « Identifiants ».";
        }
        if ($errors) {
            $_SESSION['flash_error'] = count($errors) . ' ligne(s) ignorée(s) — ' . implode(' ; ', array_slice($errors, 0, 5));
        } elseif (!$ok) {
            $_SESSION['flash_error'] = 'Aucun élève trouvé dans le fichier.';
        }
    } catch (EleveException $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    eleves_redirect();
}

if (isset($_POST['delete_eleve'])) {
    $id = (int)$_POST['delete_eleve'];
    try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE rfid SET idEleve = NULL WHERE idEleve = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM quiz_assignments WHERE idEleve = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM eleve WHERE idEleve = ?')->execute([$id]);
        $pdo->commit();
        $_SESSION['flash_success'] = 'Élève supprimé avec succès !';
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Failed deleting eleve: ' . $e->getMessage());
        $_SESSION['flash_error'] = "Erreur lors de la suppression de l'élève.";
    }
    eleves_redirect();
}

if (isset($_POST['add_eleve']) || isset($_POST['update_eleve'])) {
    $id = isset($_POST['update_eleve']) ? (int)$_POST['update_eleve'] : 0;
    $t = static fn(string $k) => trim((string)($_POST[$k] ?? ''));
    try {
        $old = null;
        if ($id) {
            $s = $pdo->prepare('SELECT * FROM eleve WHERE idEleve = ?');
            $s->execute([$id]);
            if (!($old = $s->fetch())) {
                throw new EleveException('Élève introuvable.');
            }
        }
        if ($t('prenom') === '' || $t('nom') === '') {
            throw new EleveException('Le prénom et le nom sont obligatoires.');
        }
        if ($t('email') !== '' && !filter_var($t('email'), FILTER_VALIDATE_EMAIL)) {
            throw new EleveException("L'email de l'élève est invalide.");
        }
        $bus = (int)$t('bus') ?: null;
        if ($bus) {
            $s = $pdo->prepare('SELECT capacite, (SELECT COUNT(*) FROM eleve WHERE idBus = b.idBus AND idEleve <> ?) AS n FROM bus b WHERE idBus = ?');
            $s->execute([$id, $bus]);
            $b = $s->fetch();
            if (!$b) {
                $bus = null;
            } elseif ((int)$b['capacite'] > 0 && (int)$b['n'] >= (int)$b['capacite']) {
                throw new EleveException("Ce bus est complet ({$b['capacite']} places).");
            }
        }
        $rfid = $t('rfid') ?: null;
        $pdo->beginTransaction();
        if ($rfid !== null && $rfid !== ($old['rfidCode'] ?? null)) {
            $s = $pdo->prepare("SELECT 1 FROM rfid WHERE codeRfid = ? AND statut = 'actif' AND (idEleve IS NULL OR idEleve = ?) FOR UPDATE");
            $s->execute([$rfid, $id]);
            if (!$s->fetchColumn()) {
                throw new EleveException("La carte RFID choisie n'est pas disponible.");
            }
        }
        $f = [
            'prenomeleve' => $t('prenom'), 'nomeleve' => $t('nom'), 'classe' => $t('classe') ?: null,
            'datedenaissance' => $t('birth') !== '' ? eb_valid_date($t('birth'), '') ?: null : null,
            'rfidCode' => $rfid, 'idBus' => $bus, 'email_eleve' => $t('email') ?: null,
            'idparent' => eleves_save_parent($pdo, $_POST, $old && $old['idparent'] ? (int)$old['idparent'] : null),
        ];
        $pwd = (string)($_POST['password'] ?? '');
        if ($pwd !== '' || !$id) {
            $f['password_eleve'] = password_hash($pwd !== '' ? $pwd : eleves_random_password(), PASSWORD_DEFAULT);
        }
        if ($id) {
            $pdo->prepare('UPDATE eleve SET ' . implode(', ', array_map(static fn($k) => "$k = ?", array_keys($f))) . ' WHERE idEleve = ?')
                ->execute(array_merge(array_values($f), [$id]));
        } else {
            $pdo->prepare('INSERT INTO eleve (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(',', array_fill(0, count($f), '?')) . ')')
                ->execute(array_values($f));
            $id = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('UPDATE rfid SET idEleve = NULL WHERE idEleve = ? AND NOT (codeRfid <=> ?)')->execute([$id, $rfid]);
        if ($rfid !== null) {
            $pdo->prepare('UPDATE rfid SET idEleve = ? WHERE codeRfid = ?')->execute([$id, $rfid]);
        }
        $pdo->commit();
        $_SESSION['flash_success'] = $old ? 'Élève modifié avec succès !'
            : 'Élève ajouté avec succès !' . ($pwd === '' ? ' Générez son mot de passe dans « Identifiants ».' : '');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            $_SESSION['flash_error'] = eleves_db_error($e);
        } elseif ($e instanceof EleveException) {
            $_SESSION['flash_error'] = $e->getMessage();
        } else {
            throw $e;
        }
    }
    eleves_redirect();
}
