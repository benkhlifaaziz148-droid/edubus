<?php
/**
 * Badge RFID envoyé directement par le lecteur du bus (sans passer par Supabase).
 * POST {"code": "...", "timestamp": "AAAA-MM-JJ HH:MM:SS"} avec l'en-tête X-Device-Key.
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/presence.php';
eb_api('POST');
eb_require_device_or_admin();

$in = eb_input();
$code = trim((string)($in['code'] ?? $in['coderfid'] ?? ''));
if ($code === '' || strlen($code) > 100) {
    eb_json(['success' => false, 'message' => 'Code RFID requis'], 400);
}
// L'heure du lecteur est utilisée pour les badges renvoyés après une coupure réseau.
$when = eb_scan_time($in['timestamp'] ?? null);
if (!$when || !strtotime($when) || strtotime($when) > time() + 300 || strtotime($when) < time() - 7 * 86400) {
    $when = date('Y-m-d H:i:s');
}
$date = substr($when, 0, 10);
$lock = 'edubus_rfid_' . md5($code);

try {
    $pdo->prepare('SELECT GET_LOCK(?, 5)')->execute([$lock]);
    $s = $pdo->prepare('SELECT idEleve, TRIM(CONCAT(prenomeleve, " ", nomeleve)) AS nom FROM eleve WHERE rfidCode = ? LIMIT 1');
    $s->execute([$code]);
    $eleve = $s->fetch();
    if (!$eleve) {
        $pdo->prepare("INSERT IGNORE INTO rfid (codeRfid, statut) VALUES (?, 'actif')")->execute([$code]);
        eb_json(['success' => true, 'known' => false, 'statut' => 'pending', 'name' => 'Inconnu',
                 'message' => "Carte non attribuée : affectez-la dans « Affectation RFID »."]);
    }
    $s = $pdo->prepare("SELECT statut, dateactivation FROM presence_rfid WHERE codeRfid = ? AND idEleve = ? AND dateactivation BETWEEN ? AND ?
                        AND statut IN ('montee','descente') ORDER BY dateactivation DESC, id DESC LIMIT 1");
    $s->execute([$code, $eleve['idEleve'], "$date 00:00:00", $when]);
    $last = $s->fetch();
    if ($last && strtotime($when) - strtotime($last['dateactivation']) < 20) {
        eb_json(['success' => true, 'known' => true, 'duplicate' => true, 'statut' => $last['statut'], 'name' => $eleve['nom']]);
    }
    $statut = ($last['statut'] ?? '') === 'montee' ? 'descente' : 'montee';
    $time = substr($when, 11);
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO presence_rfid (codeRfid, idEleve, statut, dateactivation) VALUES (?,?,?,?)')->execute([$code, $eleve['idEleve'], $statut, $when]);
    if ($statut === 'montee') {
        $pdo->prepare('INSERT INTO presence_daily (idEleve, date_presence, heure_montee) VALUES (?,?,?)
                       ON DUPLICATE KEY UPDATE heure_montee = COALESCE(heure_montee, VALUES(heure_montee))')->execute([$eleve['idEleve'], $date, $time]);
    } else {
        $pdo->prepare('INSERT INTO presence_daily (idEleve, date_presence, heure_descente) VALUES (?,?,?)
                       ON DUPLICATE KEY UPDATE heure_descente = VALUES(heure_descente)')->execute([$eleve['idEleve'], $date, $time]);
    }
    $pdo->commit();
    eb_json(['success' => true, 'known' => true, 'statut' => $statut, 'name' => $eleve['nom'], 'heure' => substr($time, 0, 5)]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('rfid_scan error: ' . $e->getMessage());
    eb_json(['success' => false, 'message' => 'Erreur base de données'], 500);
}
