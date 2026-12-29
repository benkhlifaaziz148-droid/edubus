<?php
/** Positions GPS : enregistrement, dernière position par bus, analyse d'éco-conduite. */
require_once __DIR__ . '/core.php';

const EB_SPEED_LIMIT = 80;        // km/h
const EB_HARSH_KMH_S = 9.0;       // variation de vitesse brusque (~2,5 m/s²)
const EB_TRACK_GAP_S = 120;       // au-delà, deux points ne forment plus un même trajet
const EB_BUS_ACTIVE_MIN = 10;     // bus « en route » si position de moins de 10 min

function eb_resolve_bus(PDO $pdo, string $busId): ?int {
    $busId = trim($busId);
    if ($busId === '') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT idBus FROM bus WHERE immatriculation = ? LIMIT 1');
    $stmt->execute([$busId]);
    $id = $stmt->fetchColumn();
    if (!$id && preg_match('/^(?:bus)?[\s_\-#]*0*(\d+)$/i', $busId, $m)) {
        $stmt = $pdo->prepare('SELECT idBus FROM bus WHERE numbus = ? LIMIT 1');
        $stmt->execute([(int)$m[1]]);
        $id = $stmt->fetchColumn();
    }
    return $id ? (int)$id : null;
}

/** Date locale à partir de l'heure UTC du module GPS (AAAAMMJJhhmmss) ou d'un timestamp Unix. */
function eb_gps_time($utc, $sentAt): string {
    $tz = new DateTimeZone(date_default_timezone_get());
    $now = time();
    $candidates = [];
    if (is_string($utc) && strlen($d = preg_replace('/\D/', '', $utc)) >= 14) {
        $dt = DateTime::createFromFormat('YmdHis', substr($d, 0, 14), new DateTimeZone('UTC'));
        if ($dt) {
            $candidates[] = $dt->getTimestamp();
        }
    }
    if (is_numeric($sentAt)) {
        $candidates[] = (int)($sentAt > 1e11 ? $sentAt / 1000 : $sentAt);
    }
    foreach ($candidates as $ts) {
        // Un module sans fix annonce une date de 1980 : on ignore les heures aberrantes.
        if ($ts > 1577836800 && $ts < $now + 86400) {
            return (new DateTime("@$ts"))->setTimezone($tz)->format('Y-m-d H:i:s');
        }
    }
    return date('Y-m-d H:i:s');
}

/** Enregistre une position. Retourne ['id', 'duplicate', 'lat', 'lng'] ou null si invalide. */
function eb_save_gps(PDO $pdo, array $in): ?array {
    $lat = eb_coord($in['latitude'] ?? $in['lat'] ?? null, 90);
    $lng = eb_coord($in['longitude'] ?? $in['lng'] ?? $in['lon'] ?? null, 180);
    if ($lat === null || $lng === null || ($lat == 0.0 && $lng == 0.0)) {
        return null;
    }
    $speed = $in['speed'] ?? $in['vitesse'] ?? null;
    $speed = is_numeric($speed) && $speed >= 0 && $speed <= 300 ? (float)$speed : null;
    $idBus = eb_resolve_bus($pdo, (string)($in['busId'] ?? $in['bus_id'] ?? $in['deviceId'] ?? ''));
    $when = eb_gps_time($in['utc'] ?? null, $in['sent_at'] ?? null);

    // Plusieurs onglets ou scripts peuvent relayer le même message MQTT.
    $lock = 'edubus_gps_' . (int)$idBus;
    $pdo->prepare('SELECT GET_LOCK(?, 3)')->execute([$lock]);
    try {
        $stmt = $pdo->prepare('SELECT idPosition FROM gps WHERE idBus <=> ? AND latitude = ? AND longitude = ?
                               AND ABS(TIMESTAMPDIFF(SECOND, dateHeure, ?)) <= 1 LIMIT 1');
        $stmt->execute([$idBus, $lat, $lng, $when]);
        if ($id = $stmt->fetchColumn()) {
            return ['id' => (int)$id, 'duplicate' => true, 'lat' => $lat, 'lng' => $lng];
        }
        $pdo->prepare('INSERT INTO gps (latitude, longitude, vitesse, dateHeure, idBus) VALUES (?,?,?,?,?)')
            ->execute([$lat, $lng, $speed, $when, $idBus]);
        return ['id' => (int)$pdo->lastInsertId(), 'duplicate' => false, 'lat' => $lat, 'lng' => $lng];
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}

/** Tous les bus avec leur dernière position connue. */
function eb_bus_positions(PDO $pdo): array {
    $rows = $pdo->query(
        "SELECT b.idBus, b.numbus, b.immatriculation, b.capacite,
                TRIM(CONCAT(COALESCE(c.prenomchauffeur,''), ' ', COALESCE(c.nomchauffeur,''))) AS chauffeur,
                (SELECT COUNT(*) FROM eleve e WHERE e.idBus = b.idBus) AS eleves,
                g.latitude, g.longitude, g.vitesse, g.dateHeure,
                TIMESTAMPDIFF(MINUTE, g.dateHeure, NOW()) AS age_min
         FROM bus b
         LEFT JOIN chauffeur c ON c.idchauffeur = b.idchauffeur
         LEFT JOIN gps g ON g.idPosition = (SELECT g2.idPosition FROM gps g2 WHERE g2.idBus = b.idBus
                                            ORDER BY g2.dateHeure DESC, g2.idPosition DESC LIMIT 1)
         ORDER BY b.numbus"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['etat'] = $r['dateHeure'] === null ? 'inconnu' : ((int)$r['age_min'] <= EB_BUS_ACTIVE_MIN ? 'actif' : 'inactif');
    }
    return $rows;
}

/** Mesures d'éco-conduite d'une série de positions triées par date (une seule série = un bus). */
function eb_eco_metrics(array $points): array {
    $m = ['points' => count($points), 'distance_km' => 0.0, 'vitesse_moy' => null, 'vitesse_max' => null, 'vitesse_min' => null,
          'accelerations' => 0, 'freinages' => 0, 'exces' => 0, 'score' => null];
    $speeds = [];
    $prev = null;
    $over = false;
    foreach ($points as $p) {
        $v = $p['vitesse'] === null ? null : (float)$p['vitesse'];
        $t = strtotime($p['dateHeure']);
        if ($v !== null) {
            $speeds[] = $v;
            if ($v > EB_SPEED_LIMIT && !$over) {
                $m['exces']++; // un excès continu compte une seule fois
            }
            $over = $v > EB_SPEED_LIMIT;
        }
        if ($prev) {
            $dt = $t - $prev['t'];
            if ($dt > 0 && $dt <= EB_TRACK_GAP_S) {
                $d = eb_haversine($prev['lat'], $prev['lng'], (float)$p['latitude'], (float)$p['longitude']);
                if ($d / ($dt / 3600) <= 200) { // saut GPS impossible ignoré
                    $m['distance_km'] += $d;
                }
                if ($v !== null && $prev['v'] !== null) {
                    $rate = ($v - $prev['v']) / $dt;
                    if ($rate >= EB_HARSH_KMH_S) {
                        $m['accelerations']++;
                    } elseif ($rate <= -EB_HARSH_KMH_S) {
                        $m['freinages']++;
                    }
                }
            }
        }
        $prev = ['t' => $t, 'v' => $v, 'lat' => (float)$p['latitude'], 'lng' => (float)$p['longitude']];
    }
    if ($speeds) {
        $m['vitesse_moy'] = round(array_sum($speeds) / count($speeds), 1);
        $m['vitesse_max'] = round(max($speeds), 1);
        $m['vitesse_min'] = round(min($speeds), 1);
        $m['score'] = (int)max(0, 100 - 5 * $m['exces'] - 3 * $m['accelerations'] - 3 * $m['freinages']);
    }
    $m['distance_km'] = round($m['distance_km'], 2);
    return $m;
}

/** Rapport d'éco-conduite par bus entre deux dates incluses. score = null sans donnée de vitesse. */
function eb_eco_report(PDO $pdo, string $from, string $to): array {
    $stmt = $pdo->prepare('SELECT idBus, latitude, longitude, vitesse, dateHeure FROM gps
                           WHERE dateHeure >= ? AND dateHeure < DATE_ADD(?, INTERVAL 1 DAY) AND idBus IS NOT NULL
                           ORDER BY idBus, dateHeure, idPosition');
    $stmt->execute([$from, $to]);
    $byBus = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $byBus[$r['idBus']][] = $r;
    }
    $out = [];
    foreach ($pdo->query("SELECT b.idBus, b.numbus, b.immatriculation, c.idchauffeur,
                                 TRIM(CONCAT(COALESCE(c.prenomchauffeur,''), ' ', COALESCE(c.nomchauffeur,''))) AS chauffeur
                          FROM bus b LEFT JOIN chauffeur c ON c.idchauffeur = b.idchauffeur ORDER BY b.numbus") as $b) {
        $out[] = $b + eb_eco_metrics($byBus[$b['idBus']] ?? []);
    }
    return $out;
}

function eb_eco_average(array $report): ?int {
    $scores = array_filter(array_column($report, 'score'), static fn($s) => $s !== null);
    return $scores ? (int)round(array_sum($scores) / count($scores)) : null;
}
