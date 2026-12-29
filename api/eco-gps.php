<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/gps.php';
eb_require_admin_json();

$date = eb_valid_date($_GET['date'] ?? null);
$idBus = (int)($_GET['idBus'] ?? 0);
$stmt = $pdo->prepare('SELECT g.*, b.numbus FROM gps g LEFT JOIN bus b ON b.idBus = g.idBus
                       WHERE g.dateHeure >= ? AND g.dateHeure < DATE_ADD(?, INTERVAL 1 DAY)' . ($idBus ? ' AND g.idBus = ?' : '') . '
                       ORDER BY g.dateHeure DESC, g.idPosition DESC LIMIT ' . max(1, min(5000, (int)($_GET['limit'] ?? 500))));
$stmt->execute($idBus ? [$date, $date, $idBus] : [$date, $date]);
$rows = $stmt->fetchAll();
$report = eb_eco_report($pdo, $date, $date);
eb_json(['success' => true, 'date' => $date, 'count' => count($rows), 'data' => $rows, 'report' => $report, 'average' => eb_eco_average($report)]);
