<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../db.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$payload = [];
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = [];
    }
} else {
    $payload = $_POST;
}

$email = isset($payload['email']) ? trim((string)$payload['email']) : '';
$password = isset($payload['password']) ? (string)$payload['password'] : '';

if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Email et mot de passe requis']);
    exit;
}

require_once __DIR__ . '/../includes/core.php';
if (eb_throttled($email)) {
    eb_json(['success' => false, 'message' => 'Trop de tentatives. Réessayez dans 10 minutes.'], 429);
}

function buildDisplayName(array $row, ?string $nomCol = null, ?string $prenomCol = null, ?string $fallbackCol = null): string {
    $nom = ($nomCol && isset($row[$nomCol])) ? trim((string)$row[$nomCol]) : '';
    $prenom = ($prenomCol && isset($row[$prenomCol])) ? trim((string)$row[$prenomCol]) : '';

    $full = trim($nom . ' ' . $prenom);
    if ($full !== '') {
        return $full;
    }

    if ($fallbackCol && isset($row[$fallbackCol])) {
        $fallback = trim((string)$row[$fallbackCol]);
        if ($fallback !== '') {
            return $fallback;
        }
    }

    return 'Utilisateur';
}

function tryLogin(
    PDO $pdo,
    string $table,
    string $emailCol,
    string $passCol,
    string $role,
    string $idCol,
    ?string $nomCol = null,
    ?string $prenomCol = null,
    ?string $fallbackNameCol = null
): ?array {
    $sql = "SELECT * FROM `$table` WHERE `$emailCol` = :email LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $GLOBALS['email']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $stored = $row[$passCol] ?? '';
    if (!is_string($stored) || $stored === '') return null;
    $ok = password_verify($GLOBALS['password'], $stored)
        || (!password_get_info($stored)['algo'] && hash_equals($stored, $GLOBALS['password']));
    if (!$ok) return null;
    // Ancien mot de passe stocké en clair : on le remplace par son empreinte
    if (password_get_info($stored)['algo'] === null || password_get_info($stored)['algo'] === 0) {
        $pdo->prepare("UPDATE `$table` SET `$passCol` = ? WHERE `$idCol` = ?")->execute([password_hash($GLOBALS['password'], PASSWORD_DEFAULT), $row[$idCol]]);
    }

    $displayName = buildDisplayName($row, $nomCol, $prenomCol, $fallbackNameCol);

    return [
        'success' => true,
        'role' => $role,
        'id' => isset($row[$idCol]) ? (int)$row[$idCol] : null,
        'email' => $GLOBALS['email'],
        'displayName' => $displayName,
        'mqttSenderName' => $displayName,
    ];
}

$result = tryLogin(
    $pdo,
    'parent',
    'email_parent',
    'password_parent',
    'parent',
    'idparent',
    'nomparent',
    'prenomparent'
);
if (!$result) {
    $result = tryLogin(
        $pdo,
        'chauffeur',
        'email_chauffeur',
        'password_chauffeur',
        'chauffeur',
        'idchauffeur',
        'nomchauffeur',
        'prenomchauffeur'
    );
}
if (!$result) {
    $result = tryLogin(
        $pdo,
        'eleve',
        'email_eleve',
        'password_eleve',
        'eleve',
        'idEleve',
        'nomeleve',
        'prenomeleve'
    );
}

if (!$result) {
    $result = tryLogin(
        $pdo,
        'admin',
        'email',
        'password',
        'admin',
        'idAdmin',
        'nomadmin',
        null,
        'nomadmin'
    );
}

if ($result) {
    eb_throttle_clear($email);
    if ($result['role'] === 'eleve') {
        // L'application n'affiche que le bus de l'élève
        $b = $pdo->prepare('SELECT b.numbus FROM eleve e JOIN bus b ON b.idBus = e.idBus WHERE e.idEleve = ?');
        $b->execute([$result['id']]);
        $result['bus'] = $b->fetchColumn() ?: null;
    }
    echo json_encode($result);
} else {
    eb_throttle_fail($email);
    echo json_encode(['success' => false, 'message' => 'Identifiants invalides']);
}
