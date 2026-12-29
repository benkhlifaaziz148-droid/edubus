<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ignore_user_abort(true);
@set_time_limit(120);
// Buffer any accidental output so the response stays valid JSON.
ob_start();

function quiz_json_exit(array $payload, int $statusCode = 200): void {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        error_log('quiz_json_exit encode failure: ' . json_last_error_msg());
        $json = '{"success":false,"message":"Erreur JSON"}';
        $statusCode = 500;
    }

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . strlen($json));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    echo $json;
    @flush();
    exit;
}

register_shutdown_function(function () {
    $err = error_get_last();
    if (!$err) {
        return;
    }

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (!in_array($err['type'] ?? 0, $fatalTypes, true)) {
        return;
    }

    // If something already produced output, replace with JSON.
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
    }

    // Avoid leaking file paths in production; keep message generic.
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur (fatal)',
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
});

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    quiz_json_exit(['success' => false, 'message' => 'Méthode non autorisée'], 405);
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../handlers/quiz-generator-service.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();
session_write_close();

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

$idCours = isset($payload['idCours']) ? (int)$payload['idCours'] : 0;
$n = isset($payload['n']) ? (int)$payload['n'] : 8;

if ($idCours <= 0) {
    quiz_json_exit(['success' => false, 'message' => 'idCours requis']);
}

$additionalConfig = [];
if (isset($payload['mode'])) {
    $additionalConfig['mode'] = $payload['mode'];
}
if (isset($payload['model'])) {
    $additionalConfig['model'] = $payload['model'];
}

$result = generate_quiz_from_file($pdo, $idCours, $n, $additionalConfig);

if (empty($result['success'])) {
    quiz_json_exit($result, isset($result['debug']['timeout']) ? 504 : 200); // Or 500 depending on exact logic, matching original roughly
}

quiz_json_exit($result);
