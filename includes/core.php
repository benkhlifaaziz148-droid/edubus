<?php
/**
 * Fonctions partagées : configuration, authentification admin, réponses JSON, géométrie, quiz.
 */

if (!function_exists('eb_config')) {

/** Charge config/<nom>.php, sinon config/<nom>.example.php. */
function eb_config(string $name): array {
    static $cache = [];
    if (isset($cache[$name])) {
        return $cache[$name];
    }
    foreach (["$name.php", "$name.example.php"] as $file) {
        $path = __DIR__ . '/../config/' . $file;
        if (is_file($path)) {
            $data = require $path;
            return $cache[$name] = is_array($data) ? $data : [];
        }
    }
    return $cache[$name] = [];
}

/** Configuration MQTT normalisée pour 'chat', 'gps' ou 'alerts'. */
function eb_mqtt_config(string $channel = 'chat'): array {
    $defaults = [
        'host' => '', 'tcpPort' => 1883, 'tlsPort' => 8883, 'websocketPort' => 8884,
        'websocketPath' => '/mqtt', 'useSSL' => true, 'port' => 8884,
        'topic' => ['gps' => 'edubus/location', 'alerts' => 'driver/alert'][$channel] ?? 'edubus/chat',
        'username' => '', 'password' => '',
    ];
    $all = eb_config('mqtt');
    $local = $channel === 'chat' ? $all : ($all[$channel] ?? []);
    unset($local['gps'], $local['alerts']);
    return array_merge($defaults, $local);
}

function eb_start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
        session_start();
    }
}

function eb_is_admin(): bool {
    eb_start_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_auth']);
}

function eb_login_admin(array $admin): void {
    eb_start_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['idAdmin'];
    $_SESSION['admin_name'] = $admin['nomadmin'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_auth'] = true;
}

function eb_json(array $data, int $code = 200): void {
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Les requêtes modifiantes venant d'un autre site sont refusées (CSRF). */
function eb_same_origin(): bool {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return true; // client non navigateur ; le cookie SameSite=Lax protège les navigateurs
    }
    $host = parse_url($origin, PHP_URL_HOST);
    $port = parse_url($origin, PHP_URL_PORT);
    return is_string($host) && strcasecmp($host . ($port ? ":$port" : ''), $_SERVER['HTTP_HOST'] ?? '') === 0;
}

/** Protège un point d'entrée AJAX réservé à l'administrateur. */
function eb_require_admin_json(): void {
    if (!eb_is_admin()) {
        eb_json(['success' => false, 'message' => 'Session expirée. Veuillez vous reconnecter.', 'error' => 'Non authentifié'], 401);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' && !eb_same_origin()) {
        eb_json(['success' => false, 'message' => 'Origine refusée', 'error' => 'Origine refusée'], 403);
    }
}

/** Corps de requête : JSON ou formulaire. */
function eb_input(): array {
    $data = json_decode((string)file_get_contents('php://input'), true);
    return is_array($data) ? $data : $_POST;
}

/** En-têtes des API mobiles + contrôle de la méthode. */
function eb_api(string ...$methods): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: ' . implode(', ', $methods) . ', OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if (!in_array($method, $methods, true)) {
        eb_json(['success' => false, 'message' => 'Méthode non autorisée'], 405);
    }
}

function eb_base_url(): string {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/(api|handlers)$#', '', $dir);
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim($dir, '/');
}

function eb_valid_date($value, ?string $default = null): string {
    if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
        && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return $value;
    }
    return $default ?? date('Y-m-d');
}

/** Coordonnée décimale valide (accepte la virgule) ou null. */
function eb_coord($value, float $max): ?float {
    if (is_string($value)) {
        $value = str_replace(',', '.', trim($value));
    }
    if (!is_numeric($value)) {
        return null;
    }
    $f = (float)$value;
    return is_finite($f) && abs($f) <= $max ? $f : null;
}

/** Distance de Haversine en kilomètres. */
function eb_haversine(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 6371 * 2 * asin(min(1.0, sqrt($a)));
}

/**
 * Ramène tous les formats de quiz rencontrés en base à une liste de
 * {type, question, choices, answer_index, explanation}.
 */
function eb_quiz_questions($json): array {
    $data = is_string($json) ? json_decode($json, true) : $json;
    if (!is_array($data)) {
        return [];
    }
    $list = isset($data['questions']) && is_array($data['questions']) ? $data['questions'] : $data;
    $out = [];
    foreach ($list as $q) {
        if (!is_array($q)) {
            continue;
        }
        $text = trim((string)($q['question'] ?? ''));
        $choices = $q['choices'] ?? $q['options'] ?? [];
        if ($text === '' || !is_array($choices) || count($choices) < 2) {
            continue;
        }
        $choices = array_values(array_map(static fn($c) => trim((string)$c), $choices));
        $idx = $q['answer_index'] ?? null;
        if (!is_numeric($idx)) {
            $answer = trim((string)($q['reponse_correcte'] ?? $q['answer'] ?? ''));
            $idx = array_search($answer, $choices, true);
            // L'IA répond parfois « B » ou « B) texte » au lieu du texte exact.
            if ($idx === false && preg_match('/^([A-D])(?:[).:\s]|$)/i', $answer, $m)) {
                $idx = ord(strtoupper($m[1])) - 65;
            }
            if ($idx === false) {
                continue; // bonne réponse inconnue : question inutilisable
            }
        }
        $idx = (int)$idx;
        while (count($choices) - 1 > $idx && end($choices) === '') {
            array_pop($choices); // l'éditeur complète toujours à 4 choix
        }
        if ($idx < 0 || $idx >= count($choices) || count($choices) < 2 || in_array('', $choices, true)) {
            continue;
        }
        $out[] = [
            'type' => 'mcq', 'question' => $text, 'choices' => $choices,
            'answer_index' => $idx, 'explanation' => (string)($q['explanation'] ?? ''),
        ];
    }
    return $out;
}

}

/** Limite les essais de mot de passe : 8 échecs par adresse IP et par compte en 10 minutes. */
if (!function_exists('eb_throttle_file')) {
    function eb_throttle_file(string $email): string {
        return sys_get_temp_dir() . '/edubus_login_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . strtolower($email));
    }

    function eb_throttled(string $email): bool {
        $f = eb_throttle_file($email);
        return is_file($f) && time() - filemtime($f) < 600 && filesize($f) >= 8;
    }

    function eb_throttle_fail(string $email): void {
        $f = eb_throttle_file($email);
        if (is_file($f) && time() - filemtime($f) >= 600) {
            @unlink($f);
        }
        @file_put_contents($f, 'x', FILE_APPEND | LOCK_EX);
    }

    function eb_throttle_clear(string $email): void {
        @unlink(eb_throttle_file($email));
    }

    /** Appels du matériel embarqué : en-tête X-Device-Key, ou session administrateur. */
    function eb_require_device_or_admin(): void {
        $key = (string)(eb_config('device')['key'] ?? '');
        $sent = (string)($_SERVER['HTTP_X_DEVICE_KEY'] ?? '');
        if ($key !== '' && $sent !== '' && hash_equals($key, $sent)) {
            return;
        }
        eb_require_admin_json();
    }
}

if (!function_exists('eb_h')) {
    function eb_h($s): string {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    /** JSON sûr à l'intérieur d'une balise <script>. */
    function eb_js($v): string {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Affiche puis efface les messages flash. */
    function eb_flash(): void {
        foreach (['flash_success' => 'success', 'flash_error' => 'danger'] as $key => $type) {
            if (!empty($_SESSION[$key])) {
                echo '<div class="alert-item ' . $type . '" style="border-left-color:var(--' . $type . ');margin-bottom:16px">'
                    . '<div style="flex:1;color:var(--' . $type . ');font-weight:600">' . eb_h($_SESSION[$key]) . '</div></div>';
                unset($_SESSION[$key]);
            }
        }
    }

    function eb_ago(?string $datetime): string {
        $s = $datetime ? time() - strtotime($datetime) : 0;
        if ($s < 60) {
            return "À l'instant";
        }
        if ($s < 3600) {
            return 'Il y a ' . intdiv($s, 60) . ' min';
        }
        if ($s < 86400) {
            return 'Il y a ' . intdiv($s, 3600) . ' h';
        }
        return $s < 7 * 86400 ? 'Il y a ' . intdiv($s, 86400) . ' jour(s)' : 'Le ' . date('d/m/Y', strtotime($datetime));
    }
}
