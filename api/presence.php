<?php
/** Présence du jour : enfants d'un parent (?idParent=) ou tous les élèves (administrateur). */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/presence.php';
eb_api('GET');

$date = eb_valid_date($_GET['date'] ?? null);
$idParent = isset($_GET['idParent']) ? (int)$_GET['idParent'] : null;
if ($idParent === null) {
    eb_require_admin_json(); // la liste complète des élèves n'est pas publique
    session_write_close();
} elseif ($idParent <= 0) {
    eb_json(['success' => false, 'message' => 'idParent invalide'], 400);
}

try {
    $sync = eb_presence_sync($pdo, $date);
    $r = eb_presence_report($pdo, $date, $idParent);
    $r['summary']['yearAbsenceTotal'] = $idParent !== null ? eb_year_absences($pdo, $date, $idParent) : 0;
    eb_json(['success' => true, 'date' => $date, 'children' => $r['children'], 'data' => $r['children'],
             'summary' => $r['summary'], 'synced' => $sync['ok']]);
} catch (Throwable $e) {
    error_log('presence api error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur serveur'], 500);
}
