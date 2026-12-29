<?php
/**
 * simple PDO connection file for edubus database
 * adjust credentials as needed for your XAMPP setup
 */
// Les variables d'environnement permettent d'utiliser une autre base (tests, production).
$host = getenv('EDUBUS_DB_HOST') ?: '127.0.0.1';
$db   = getenv('EDUBUS_DB') ?: 'edubus';
$user = getenv('EDUBUS_DB_USER') ?: 'root';
$pass = getenv('EDUBUS_DB_PASS') ?: '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Même fuseau pour PHP et MySQL (la Tunisie est à UTC+1 toute l'année).
    date_default_timezone_set('Africa/Tunis');
    $pdo->exec("SET time_zone = '+01:00'");
    require_once __DIR__ . '/ensure_schema.php';
    ensure_edubus_schema($pdo);
} catch (\PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());

    $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string)$_SERVER['HTTP_ACCEPT'] : '';
    $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
    $isApi = (strpos($uri, '/api/') !== false);
    $wantsJson = $isApi || (stripos($accept, 'application/json') !== false);

    if ($wantsJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erreur base de données',
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo 'Connexion à la base de données impossible. Vérifiez que MySQL est démarré dans XAMPP.';
    }
    exit;
}
