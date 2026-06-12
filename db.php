<?php
/**
 * simple PDO connection file for edubus database
 * adjust credentials as needed for your XAMPP setup
 */
$host = '127.0.0.1';
$db   = 'edubus';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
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
        // in production you would show a generic page and log details
        echo 'Database connection failed: ' . htmlspecialchars($e->getMessage());
    }
    exit;
}
