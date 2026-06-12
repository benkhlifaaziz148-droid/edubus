<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../db.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$payload = $_GET;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $payload = [];
        }
    } else {
        $payload = $_POST;
    }
}

$parentId = isset($payload['parentId']) ? (int)$payload['parentId'] : 0;
$parentDisplayName = null;

if ($parentId > 0) {
    try {
        $stmt = $pdo->prepare('SELECT idparent, nomparent, prenomparent FROM parent WHERE idparent = :id LIMIT 1');
        $stmt->execute([':id' => $parentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Parent introuvable']);
            exit;
        }

        $nom = trim((string)($row['nomparent'] ?? ''));
        $prenom = trim((string)($row['prenomparent'] ?? ''));
        $full = trim($nom . ' ' . $prenom);
        if ($full !== '') {
            $parentDisplayName = $full;
        }
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
        exit;
    }
}

$mqttConfig = [
    'host' => 'mqtt-dashboard.com',
    'tcpPort' => 1883,
    'tlsPort' => 8883,
    'websocketPort' => 8884,
    'websocketPath' => '/mqtt',
    'useSSL' => true,
    'port' => 8884,
    'topic' => 'edubus/chat',
    'username' => '',
    'password' => '',
];

$mqttConfigFile = __DIR__ . '/../config/mqtt.php';
if (file_exists($mqttConfigFile)) {
    $local = require $mqttConfigFile;
    if (is_array($local)) {
        $mqttConfig = array_merge($mqttConfig, $local);
    }
}

if (!isset($mqttConfig['websocketPort']) && isset($mqttConfig['port'])) {
    $mqttConfig['websocketPort'] = (int)$mqttConfig['port'];
}

$host = (string)$mqttConfig['host'];
$username = (string)($mqttConfig['username'] ?? '');
$password = (string)($mqttConfig['password'] ?? '');
$chatTopic = (string)($mqttConfig['topic'] ?? 'edubus/chat');

$tcpPort = (int)($mqttConfig['tcpPort'] ?? 1883);
$tlsPort = (int)($mqttConfig['tlsPort'] ?? 8883);
$websocketPort = (int)($mqttConfig['websocketPort'] ?? ($mqttConfig['port'] ?? 8884));
$websocketPath = (string)($mqttConfig['websocketPath'] ?? '/mqtt');
$websocketSecure = (bool)($mqttConfig['useSSL'] ?? true);

$transport = strtolower((string)($payload['transport'] ?? 'tcp'));
$secureRaw = $payload['secure'] ?? null;
$secure = $secureRaw === null ? true : filter_var($secureRaw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
if ($secure === null) {
    $secure = true;
}

$useWebSocket = ($transport === 'ws' || $transport === 'websocket');
$port = $useWebSocket
    ? $websocketPort
    : ($secure ? $tlsPort : $tcpPort);

$expiresAt = date('c', time() + 3600);
$clientId = isset($payload['clientId']) && trim((string)$payload['clientId']) !== ''
    ? trim((string)$payload['clientId'])
    : (($parentId > 0)
        ? ('parent-' . $parentId)
        : ('client-' . bin2hex(random_bytes(4))));
$parentTopic = 'edubus/parent/' . $parentId;

echo json_encode([
    'success' => true,
    'host' => $host,
    'port' => $port,
    'useWebSocket' => $useWebSocket,
    'secure' => $secure,
    'username' => $username,
    'password' => $password,
    'clientId' => $clientId,
    'topic' => $chatTopic,
    'chatTopic' => $chatTopic,
    'parentTopic' => $parentId > 0 ? $parentTopic : null,
    'parentId' => $parentId > 0 ? $parentId : null,
    'senderName' => $parentDisplayName,
    'tcpPort' => $tcpPort,
    'tlsPort' => $tlsPort,
    'websocketPort' => $websocketPort,
    'websocketPath' => $websocketPath,
    'websocketSecure' => $websocketSecure,
    'transport' => $useWebSocket ? 'websocket' : 'tcp',
    'expiresAt' => $expiresAt,
]);
