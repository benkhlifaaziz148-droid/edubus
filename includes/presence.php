<?php
/**
 * Présence RFID : synchronisation Supabase -> MySQL puis calcul des présences.
 * Convention : le Raspberry Pi envoie l'heure locale sans fuseau, l'heure affichée est donc celle lue telle quelle.
 */
require_once __DIR__ . '/core.php';

const EB_ABSENT_AFTER = '10:00'; // aujourd'hui, un élève non badgé est absent après cette heure

function eb_supabase(string $method, string $query, ?array $body = null): array {
    $cfg = eb_config('supabase');
    if (empty($cfg['url']) || empty($cfg['key']) || getenv('EDUBUS_OFFLINE')) {
        return ['ok' => false, 'error' => 'Supabase non configuré', 'data' => []];
    }
    $ch = curl_init(rtrim($cfg['url'], '/') . '/rest/v1/' . ($cfg['table'] ?? 'rfid') . '?' . $query);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['apikey: ' . $cfg['key'], 'Authorization: Bearer ' . $cfg['key'],
                               'Content-Type: application/json', 'Prefer: return=minimal'],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($err !== '' || $code < 200 || $code >= 300) {
        error_log("Supabase $method HTTP $code $err " . substr((string)$resp, 0, 200));
        return ['ok' => false, 'error' => $err !== '' ? 'Supabase injoignable' : "Supabase HTTP $code", 'data' => []];
    }
    $data = json_decode((string)$resp, true);
    return ['ok' => true, 'error' => null, 'data' => is_array($data) ? $data : []];
}

/** « 2026-06-18T04:14:13+00:00 » -> « 2026-06-18 04:14:13 » (heure locale du lecteur). */
function eb_scan_time($raw): ?string {
    return is_string($raw) && preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})/', $raw, $m) ? "$m[1] $m[2]" : null;
}

/** Récupère les badges d'une journée et met à jour presence_rfid / presence_daily. */
function eb_presence_sync(PDO $pdo, string $date): array {
    // L'application mobile interroge souvent cette API : au plus une synchronisation toutes les 5 s par date.
    $stamp = sys_get_temp_dir() . '/edubus_sync_' . md5(__DIR__ . getenv('EDUBUS_DB') . $date);
    if (is_file($stamp) && time() - filemtime($stamp) < 5) {
        return ['ok' => true, 'error' => null, 'cached' => true];
    }
    $next = date('Y-m-d', strtotime("$date +1 day"));
    $res = eb_supabase('GET', 'select=*&dateactivation=gte.' . $date . 'T00:00:00&dateactivation=lt.' . $next . 'T00:00:00&order=dateactivation.asc');
    if (!$res['ok']) {
        return $res;
    }
    eb_presence_store($pdo, $date, $res['data']);
    @touch($stamp);
    return ['ok' => true, 'error' => null];
}

/** Enregistre les lignes reçues. $push=false pour ne rien renvoyer à Supabase. */
function eb_presence_store(PDO $pdo, string $date, array $rows, bool $push = true): void {
    $byCard = [];
    foreach ($pdo->query("SELECT idEleve, rfidCode FROM eleve WHERE rfidCode IS NOT NULL AND rfidCode <> ''") as $e) {
        $byCard[$e['rfidCode']] = (int)$e['idEleve'];
    }
    $known = array_flip(array_map('intval', $pdo->query('SELECT idEleve FROM eleve')->fetchAll(PDO::FETCH_COLUMN)));

    $save = $pdo->prepare('INSERT INTO presence_rfid (supabase_idrfid, codeRfid, idEleve, statut, dateactivation) VALUES (?,?,?,?,?)
                           ON DUPLICATE KEY UPDATE codeRfid=VALUES(codeRfid), idEleve=VALUES(idEleve), statut=VALUES(statut), dateactivation=VALUES(dateactivation)');
    $pool = $pdo->prepare("INSERT IGNORE INTO rfid (codeRfid, statut) VALUES (?, 'actif')");
    $last = [];
    $daily = [];
    foreach ($rows as $r) {
        $card = trim((string)($r['coderfid'] ?? ''));
        $id = $r['idrfid'] ?? null;
        $when = eb_scan_time($r['dateactivation'] ?? null);
        if ($card === '' || !$id || !$when) {
            continue;
        }
        // La carte fait foi ; ideleve de Supabase peut désigner un élève supprimé.
        $eleve = $byCard[$card] ?? null;
        if (!$eleve && isset($known[(int)($r['ideleve'] ?? 0)])) {
            $eleve = (int)$r['ideleve'];
        }
        $statut = strtolower(trim((string)($r['statut'] ?? '')));
        $fix = [];
        if ($eleve && !in_array($statut, ['montee', 'descente'], true)) {
            $statut = ($last[$card] ?? '') === 'montee' ? 'descente' : 'montee';
            $fix['statut'] = $statut;
        }
        if ($eleve && (int)($r['ideleve'] ?? 0) !== $eleve) {
            $fix['ideleve'] = $eleve;
        }
        if ($fix && $push) {
            eb_supabase('PATCH', 'idrfid=eq.' . rawurlencode((string)$id), $fix);
        }
        $last[$card] = $statut;
        $save->execute([$id, $card, $eleve, $statut ?: null, $when]);
        if (!$eleve) {
            $pool->execute([$card]); // carte inconnue : proposée dans « Affectation RFID », jamais attribuée au hasard
            continue;
        }
        $time = substr($when, 11);
        $daily[$eleve] ??= [null, null];
        if ($statut === 'montee') {
            $daily[$eleve][0] ??= $time;
        } else {
            $daily[$eleve][1] = $time;
        }
    }
    $up = $pdo->prepare('INSERT INTO presence_daily (idEleve, date_presence, heure_montee, heure_descente) VALUES (?,?,?,?)
                         ON DUPLICATE KEY UPDATE heure_montee=COALESCE(VALUES(heure_montee), heure_montee), heure_descente=COALESCE(VALUES(heure_descente), heure_descente)');
    foreach ($daily as $eleve => [$in, $out]) {
        $up->execute([$eleve, $date, $in, $out]);
    }
}

/** Jour de transport : du lundi au samedi. */
function eb_is_school_day(string $date): bool {
    return (int)date('N', strtotime($date)) !== 7;
}

function eb_presence_status(?string $montee, ?string $descente, string $date): string {
    if ($montee || $descente) {
        return 'present';
    }
    $today = date('Y-m-d');
    if (!eb_is_school_day($date) || $date > $today || ($date === $today && date('H:i') < EB_ABSENT_AFTER)) {
        return 'pending';
    }
    return 'absent';
}

/** Présence de tous les élèves (ou des enfants d'un parent) pour une date. */
function eb_presence_report(PDO $pdo, string $date, ?int $idParent = null): array {
    $stmt = $pdo->prepare(
        'SELECT e.idEleve, e.nomeleve, e.prenomeleve, e.classe, e.rfidCode, b.numbus, pd.heure_montee, pd.heure_descente
         FROM eleve e LEFT JOIN bus b ON b.idBus = e.idBus
         LEFT JOIN presence_daily pd ON pd.idEleve = e.idEleve AND pd.date_presence = ?'
        . ($idParent !== null ? ' WHERE e.idparent = ?' : '') . ' ORDER BY e.nomeleve, e.prenomeleve');
    $stmt->execute($idParent !== null ? [$date, $idParent] : [$date]);
    $sum = ['total' => 0, 'present' => 0, 'absent' => 0, 'pending' => 0];
    $list = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $status = eb_presence_status($e['heure_montee'], $e['heure_descente'], $date);
        $sum['total']++;
        $sum[$status]++;
        $list[] = [
            'idEleve' => (int)$e['idEleve'], 'nomeleve' => $e['nomeleve'], 'prenomeleve' => $e['prenomeleve'],
            'name' => trim($e['prenomeleve'] . ' ' . $e['nomeleve']), 'classe' => $e['classe'], 'rfidCode' => $e['rfidCode'],
            'bus' => $e['numbus'] !== null ? 'BUS-' . $e['numbus'] : '',
            'heureMontee' => substr((string)$e['heure_montee'], 0, 5), 'heureDescente' => substr((string)$e['heure_descente'], 0, 5),
            'status' => $status,
        ];
    }
    return ['children' => $list, 'summary' => $sum];
}

function eb_school_year_start(string $date): string {
    $y = (int)substr($date, 0, 4);
    return ((int)substr($date, 5, 2) >= 9 ? $y : $y - 1) . '-09-01';
}

/**
 * Présents / absents par jour. Seuls les jours où au moins un badge a été lu comptent :
 * un jour férié ou une panne du lecteur ne doit pas rendre tout le monde absent.
 */
function eb_presence_history(PDO $pdo, string $from, string $to): array {
    $total = (int)$pdo->query('SELECT COUNT(*) FROM eleve')->fetchColumn();
    $stmt = $pdo->prepare('SELECT date_presence, COUNT(*) n FROM presence_daily WHERE date_presence BETWEEN ? AND ?
                           AND (heure_montee IS NOT NULL OR heure_descente IS NOT NULL) GROUP BY date_presence ORDER BY date_presence');
    $stmt->execute([$from, $to]);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $d => $n) {
        $out[$d] = ['present' => (int)$n, 'absent' => max(0, $total - (int)$n)];
    }
    return $out;
}

/** Absences cumulées des enfants d'un parent depuis la rentrée. */
function eb_year_absences(PDO $pdo, string $date, int $idParent): int {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM (SELECT DISTINCT date_presence d FROM presence_daily
                               WHERE date_presence BETWEEN ? AND LEAST(?, DATE_SUB(CURDATE(), INTERVAL 1 DAY))
                               AND (heure_montee IS NOT NULL OR heure_descente IS NOT NULL)) j
         JOIN eleve e ON e.idparent = ?
         LEFT JOIN presence_daily pd ON pd.idEleve = e.idEleve AND pd.date_presence = j.d
         WHERE pd.id IS NULL');
    $stmt->execute([eb_school_year_start($date), $date, $idParent]);
    return (int)$stmt->fetchColumn();
}
