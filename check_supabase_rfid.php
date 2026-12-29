<?php
/** Diagnostic en ligne de commande : php check_supabase_rfid.php */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/includes/core.php';
$cfg = eb_config('supabase');
if (empty($cfg['url']) || empty($cfg['key'])) {
    exit("Supabase n'est pas configuré (config/supabase.php).\n");
}
$ch = curl_init(rtrim($cfg['url'], '/') . '/rest/v1/' . rawurlencode($cfg['table'] ?? 'rfid') . '?select=*&limit=20');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => ['apikey: ' . $cfg['key'], 'Authorization: Bearer ' . $cfg['key']]]);
$body = curl_exec($ch);
echo $body === false ? 'Erreur : ' . curl_error($ch) . "\n" : 'HTTP ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n$body\n";
