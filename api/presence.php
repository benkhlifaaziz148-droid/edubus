<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../db.php';

$idParent = $_GET['idParent'] ?? null;
if (!$idParent || !is_numeric($idParent)) {
    echo json_encode(['success' => false, 'message' => 'idParent valide requis']);
    exit;
}

$selectedDate = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$supabaseUrl = 'https://your-project.supabase.co';
$supabaseApiKey = 'your-anon-key';

function buildSupabaseDateRangeUtc($dateYmd) {
    $tzName = date_default_timezone_get() ?: 'UTC';
    $tz = new DateTimeZone($tzName);
    $localStart = new DateTimeImmutable($dateYmd . ' 00:00:00', $tz);
    $localEnd = $localStart->modify('+1 day');
    $startUtc = $localStart->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    $endUtc = $localEnd->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    return [$startUtc, $endUtc, $tzName];
}

function fetchSupabaseRfid($supabaseUrl, $supabaseApiKey, $startUtc, $endUtc) {
    $query = http_build_query([
        'select' => '*',
        'dateactivation' => 'gte.' . $startUtc,
        'dateactivation' => 'lt.' . $endUtc,
        'order' => 'dateactivation.asc',
    ]);
    $url = rtrim($supabaseUrl, '/') . '/rest/v1/rfid?' . $query;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'apikey: ' . $supabaseApiKey,
        'Authorization: Bearer ' . $supabaseApiKey,
        'Content-Type: application/json',
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        return is_array($data) ? $data : [];
    }
    return [];
}

try {
    // Get children of parent
    $stmt = $pdo->prepare("SELECT idEleve, nomeleve, prenomeleve, classe, rfidCode FROM eleve WHERE idparent = :idParent");
    $stmt->execute([':idParent' => $idParent]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$children) {
        echo json_encode(['success' => true, 'children' => [], 'summary' => ['total' => 0, 'present' => 0, 'absent' => 0, 'pending' => 0, 'yearAbsenceTotal' => 0]]);
        exit;
    }

    $childrenMap = [];
    foreach ($children as $child) {
        $child['heureMontee'] = '';
        $child['heureDescente'] = '';
        $child['status'] = 'pending';
        // Bus ?? Maybe join with bus later, but for now ignore or set empty
        $child['bus'] = '';
        $childrenMap[$child['idEleve']] = $child;
    }

    // Fetch from Supabase
    [$startUtc, $endUtc, $activeTz] = buildSupabaseDateRangeUtc($selectedDate);
    $presenceToday = fetchSupabaseRfid($supabaseUrl, $supabaseApiKey, $startUtc, $endUtc);

    foreach ($presenceToday as $row) {
        $ideleve = $row['ideleve'] ?? null;
        if (!$ideleve) {
            // Check if card matches any child
            $card = $row['coderfid'] ?? '';
            foreach ($childrenMap as $cid => $child) {
                if ($child['rfidCode'] === $card) {
                    $ideleve = $cid;
                    break;
                }
            }
        }

        if ($ideleve && isset($childrenMap[$ideleve])) {
            $status = strtolower(trim((string)($row['statut'] ?? '')));
            $dt = $row['dateactivation'] ?? null;
            if ($dt) {
                // Convert UTC to Local time
                $dtLocal = new DateTimeImmutable($dt, new DateTimeZone('UTC'));
                $dtLocal = $dtLocal->setTimezone(new DateTimeZone(date_default_timezone_get() ?: 'UTC'));
                $timeStr = $dtLocal->format('H:i');

                if ($status === 'montee' && empty($childrenMap[$ideleve]['heureMontee'])) {
                    $childrenMap[$ideleve]['heureMontee'] = $timeStr;
                    $childrenMap[$ideleve]['status'] = 'present';
                }
                if ($status === 'descente') {
                    $childrenMap[$ideleve]['heureDescente'] = $timeStr;
                    // Keep present/absent logic similar to what app expects
                    $childrenMap[$ideleve]['status'] = 'absent'; // Departure usually marks them absent from the bus, or maybe returned home
                }
            }
            if ($status) {
              // we can keep it as is, or use the mapped values
              // but the logic above maps it
            }
        }
    }

    $finalChildren = array_values($childrenMap);
    $presentCount = 0;
    $absentCount = 0;
    $pendingCount = 0;

    foreach ($finalChildren as $child) {
        if ($child['heureMontee'] && !$child['heureDescente']) {
            $presentCount++; // In bus
        } elseif ($child['heureDescente']) {
            $absentCount++; // Left bus
        } else {
            $pendingCount++;
        }
    }

    echo json_encode([
        'success' => true,
        'children' => $finalChildren,
        'summary' => [
            'total' => count($finalChildren),
            'present' => $presentCount,
            'absent'  => $absentCount,
            'pending' => $pendingCount,
            'yearAbsenceTotal' => 0
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
}