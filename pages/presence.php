<?php
// Presence page markup from design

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
  $queryParts = [
    'select=*',
    'dateactivation=gte.' . urlencode($startUtc),
    'dateactivation=lt.' . urlencode($endUtc),
    'order=dateactivation.asc'
  ];
  $url = rtrim($supabaseUrl, '/') . '/rest/v1/rfid?' . implode('&', $queryParts);
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'apikey: ' . $supabaseApiKey,
    'Authorization: Bearer ' . $supabaseApiKey,
    'Content-Type: application/json',
  ]);

  $response = curl_exec($ch);
  if (curl_errno($ch)) {
    error_log('Supabase RFID curl error: ' . curl_error($ch));
    curl_close($ch);
    return [];
  }

  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($httpCode < 200 || $httpCode >= 300) {
    error_log('Supabase RFID HTTP error: ' . $httpCode . ' response=' . $response);
    return [];
  }

  $data = json_decode($response, true);
  return is_array($data) ? $data : [];
}

function updateSupabaseRfidIdeleve($supabaseUrl, $supabaseApiKey, $idrfid, $ideleve) {
  if (!$idrfid || !$ideleve) {
    return false;
  }
  $query = http_build_query([
    'idrfid' => 'eq.' . $idrfid,
  ]);
  $url = rtrim($supabaseUrl, '/') . '/rest/v1/rfid?' . $query;
  $payload = json_encode([
    'ideleve' => (int)$ideleve,
  ]);

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'apikey: ' . $supabaseApiKey,
    'Authorization: Bearer ' . $supabaseApiKey,
    'Content-Type: application/json',
    'Prefer: return=minimal',
  ]);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

  $response = curl_exec($ch);
  if (curl_errno($ch)) {
    error_log('Supabase RFID update error: ' . curl_error($ch));
    curl_close($ch);
    return false;
  }
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($httpCode < 200 || $httpCode >= 300) {
    error_log('Supabase RFID update HTTP error: ' . $httpCode . ' response=' . $response);
    return false;
  }

  return true;
}

function updateSupabaseRfidFields($supabaseUrl, $supabaseApiKey, $idrfid, array $fields) {
  if (!$idrfid || empty($fields)) {
    return false;
  }
  $query = http_build_query([
    'idrfid' => 'eq.' . $idrfid,
  ]);
  $url = rtrim($supabaseUrl, '/') . '/rest/v1/rfid?' . $query;
  $payload = json_encode($fields);

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'apikey: ' . $supabaseApiKey,
    'Authorization: Bearer ' . $supabaseApiKey,
    'Content-Type: application/json',
    'Prefer: return=minimal',
  ]);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

  $response = curl_exec($ch);
  if (curl_errno($ch)) {
    error_log('Supabase RFID update error: ' . curl_error($ch));
    curl_close($ch);
    return false;
  }
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($httpCode < 200 || $httpCode >= 300) {
    error_log('Supabase RFID update HTTP error: ' . $httpCode . ' response=' . $response);
    return false;
  }

  return true;
}

function assignRfidToStudent($pdo, $studentId, $codeRfid) {
  if (!$pdo || !$studentId || $codeRfid === '') {
    return false;
  }
  $stmt = $pdo->prepare(
    "UPDATE eleve SET rfidCode = :code WHERE idEleve = :id AND (rfidCode IS NULL OR rfidCode = '')"
  );
  $stmt->execute([
    ':code' => $codeRfid,
    ':id' => $studentId,
  ]);
  return $stmt->rowCount() > 0;
}

function fetchNextUnassignedStudent($pdo) {
  if (!$pdo) {
    return null;
  }
  $stmt = $pdo->query(
    "SELECT idEleve, prenomeleve, nomeleve FROM eleve WHERE (rfidCode IS NULL OR rfidCode = '') ORDER BY idEleve ASC LIMIT 1"
  );
  $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
  return $row ?: null;
}

function ensurePresenceRfidTable($pdo) {
  $pdo->exec(
    "CREATE TABLE IF NOT EXISTS presence_rfid (\n" .
    "  id INT AUTO_INCREMENT PRIMARY KEY,\n" .
    "  supabase_idrfid BIGINT NOT NULL UNIQUE,\n" .
    "  codeRfid VARCHAR(100) NOT NULL,\n" .
    "  idEleve INT NULL,\n" .
    "  statut VARCHAR(20) NULL,\n" .
    "  dateactivation DATETIME NULL,\n" .
    "  synced_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
    "  INDEX idx_presence_rfid_eleve (idEleve),\n" .
    "  INDEX idx_presence_rfid_code (codeRfid)\n" .
    ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
  );
}

$selectedDate = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
  $selectedDate = date('Y-m-d');
}

[$startUtc, $endUtc, $activeTz] = buildSupabaseDateRangeUtc($selectedDate);
$presenceToday = fetchSupabaseRfid($supabaseUrl, $supabaseApiKey, $startUtc, $endUtc);

// Build local student lookup by RFID and ID.
$studentsByRfid = [];
$studentsById = [];
try {
  if (isset($pdo)) {
    $stmt = $pdo->query("SELECT idEleve, prenomeleve, nomeleve, rfidCode FROM eleve WHERE rfidCode IS NOT NULL AND rfidCode <> ''");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
      $rfid = $row['rfidCode'] ?? '';
      $id = $row['idEleve'] ?? null;
      $name = trim(($row['prenomeleve'] ?? '') . ' ' . ($row['nomeleve'] ?? ''));
      if ($rfid !== '') {
        $studentsByRfid[$rfid] = [
          'id' => $id,
          'name' => $name,
        ];
      }
      if ($id) {
        $studentsById[$id] = $name;
      }
    }
  }
} catch (PDOException $e) {
  error_log('Presence student lookup error: ' . $e->getMessage());
}

// Auto-assign ideleve in Supabase when missing and a local RFID match exists.
// If the scan is pending and we assign it, force statut to montee for the first scan.
foreach ($presenceToday as $idx => $row) {
  $card = $row['coderfid'] ?? '';
  $idrfid = $row['idrfid'] ?? null;
  $ideleve = $row['ideleve'] ?? null;
  $status = strtolower(trim((string)($row['statut'] ?? '')));
  if ($card === '' || $ideleve) {
    continue;
  }

  $targetId = null;
  $targetName = '';

  if (isset($studentsByRfid[$card])) {
    $targetId = $studentsByRfid[$card]['id'] ?? null;
    $targetName = $studentsByRfid[$card]['name'] ?? '';
  } elseif (isset($pdo)) {
    $candidate = fetchNextUnassignedStudent($pdo);
    if ($candidate) {
      $candidateId = $candidate['idEleve'] ?? null;
      if ($candidateId && assignRfidToStudent($pdo, $candidateId, $card)) {
        $targetId = $candidateId;
        $targetName = trim(($candidate['prenomeleve'] ?? '') . ' ' . ($candidate['nomeleve'] ?? ''));
        $studentsByRfid[$card] = [
          'id' => $targetId,
          'name' => $targetName,
        ];
        if ($targetId) {
          $studentsById[$targetId] = $targetName;
        }
      }
    }
  }

  if (!$targetId) {
    continue;
  }

  $updateFields = [
    'ideleve' => (int)$targetId,
  ];
  if ($status === 'pending' || $status === '') {
    $updateFields['statut'] = 'montee';
  }

  if (updateSupabaseRfidFields($supabaseUrl, $supabaseApiKey, $idrfid, $updateFields)) {
    $presenceToday[$idx]['ideleve'] = $targetId;
    if (isset($updateFields['statut'])) {
      $presenceToday[$idx]['statut'] = $updateFields['statut'];
    }
  }
}

// Sync Supabase scans into local MySQL for reporting.
if (isset($pdo)) {
  try {
    ensurePresenceRfidTable($pdo);
    $syncStmt = $pdo->prepare(
      "INSERT INTO presence_rfid (supabase_idrfid, codeRfid, idEleve, statut, dateactivation)\n" .
      "VALUES (:supabase_idrfid, :codeRfid, :idEleve, :statut, :dateactivation)\n" .
      "ON DUPLICATE KEY UPDATE codeRfid=VALUES(codeRfid), idEleve=VALUES(idEleve), statut=VALUES(statut), dateactivation=VALUES(dateactivation)"
    );

    foreach ($presenceToday as $row) {
      $idrfid = $row['idrfid'] ?? null;
      $card = $row['coderfid'] ?? '';
      if (!$idrfid || $card === '') {
        continue;
      }
      $ideleve = $row['ideleve'] ?? null;
      if (!$ideleve && isset($studentsByRfid[$card])) {
        $ideleve = $studentsByRfid[$card]['id'] ?? null;
      }
      $dateactivation = $row['dateactivation'] ?? null;
      $dateactivation = $dateactivation ? gmdate('Y-m-d H:i:s', strtotime($dateactivation)) : null;

      $syncStmt->execute([
        ':supabase_idrfid' => $idrfid,
        ':codeRfid' => $card,
        ':idEleve' => $ideleve,
        ':statut' => $row['statut'] ?? null,
        ':dateactivation' => $dateactivation,
      ]);
    }
  } catch (PDOException $e) {
    error_log('Presence sync error: ' . $e->getMessage());
  }
}

// Aggregate daily presence rows by RFID with montee/descente times.
$presenceDaily = [];
foreach ($presenceToday as $row) {
  $card = $row['coderfid'] ?? '';
  if ($card === '') {
    continue;
  }
  if (!isset($presenceDaily[$card])) {
    $presenceDaily[$card] = [
      'coderfid' => $card,
      'ideleve' => $row['ideleve'] ?? null,
      'name' => '',
      'date' => $selectedDate,
      'montee' => null,
      'descente' => null,
      'statut' => $row['statut'] ?? '',
    ];
  }

  $status = strtolower(trim((string)($row['statut'] ?? '')));
  $dt = $row['dateactivation'] ?? null;
  if ($status === 'montee' && !$presenceDaily[$card]['montee']) {
    $presenceDaily[$card]['montee'] = $dt;
  }
  if ($status === 'descente') {
    $presenceDaily[$card]['descente'] = $dt;
  }
  $presenceDaily[$card]['statut'] = $row['statut'] ?? $presenceDaily[$card]['statut'];
  if (empty($presenceDaily[$card]['ideleve']) && !empty($row['ideleve'])) {
    $presenceDaily[$card]['ideleve'] = $row['ideleve'];
  }
}

foreach ($presenceDaily as $card => $row) {
  $id = $row['ideleve'] ?? null;
  if (!$id && isset($studentsByRfid[$card])) {
    $id = $studentsByRfid[$card]['id'];
    $presenceDaily[$card]['ideleve'] = $id;
  }
  if ($id && isset($studentsById[$id])) {
    $presenceDaily[$card]['name'] = $studentsById[$id];
  } elseif (isset($studentsByRfid[$card])) {
    $presenceDaily[$card]['name'] = $studentsByRfid[$card]['name'];
  }
}

// Compute summary counts from daily aggregated rows.
$presentCount = 0;
$absentCount = 0;
$pendingCount = 0;
foreach ($presenceDaily as $row) {
  $hasMontee = !empty($row['montee']);
  $hasDescente = !empty($row['descente']);
  if ($hasMontee) {
    $presentCount++;
  } elseif ($hasDescente) {
    $absentCount++;
  } else {
    $pendingCount++;
  }
}

$presenceDailyRows = array_values($presenceDaily);
?>
<div class="content<?= (isset($currentPage) && $currentPage==='presence') ? ' active' : '' ?>" id="page-presence">
    <div class="section-header">
      <div><div class="section-title">Présence RFID / NFC</div><div class="section-subtitle">Date: <?= htmlspecialchars($selectedDate) ?></div></div>
      <div style="display:flex;gap:10px;align-items:center">
      <input type="date" id="presence-date" class="form-control" style="max-width:180px" value="<?= htmlspecialchars($selectedDate) ?>" onchange="window.location.href = '?page=presence&date=' + this.value">
        <button class="btn btn-secondary"><i class="fas fa-file-export"></i> Exporter</button>
      </div>
    </div>
    <div class="mini-stats">
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--success)"><?= (int)$presentCount ?></div><div class="mini-stat-label">Présents</div></div>
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--danger)"><?= (int)$absentCount ?></div><div class="mini-stat-label">Absents</div></div>
    <div class="mini-stat"><div class="mini-stat-val" style="color:var(--warning)"><?= (int)$pendingCount ?></div><div class="mini-stat-label">Non badgés</div></div>
    </div>
    <div class="card">
      <div class="tabs">
        <div class="tab active">Tous</div>
        <div class="tab">Présents</div>
        <div class="tab">Absents</div>
        <div class="tab">Historique</div>
      </div>
      <div id="presence-table-wrap"></div>
    </div>
  </div>

<script>
window.presenceRecords = <?= json_encode($presenceToday, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
window.presenceDaily = <?= json_encode($presenceDailyRows, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
window.presenceDate = <?= json_encode($selectedDate, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
</script>
