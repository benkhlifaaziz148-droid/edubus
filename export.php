<?php
/** Export des rapports : ?type=presence|eco|education|complet&from=&to=&format=pdf|csv */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/stats.php';
require_once __DIR__ . '/includes/pdf.php';
if (!eb_is_admin()) {
    header('Location: login.php');
    exit;
}
$types = ['presence' => 'Rapport de présence', 'eco' => "Rapport d'éco-conduite", 'education' => 'Rapport pédagogique', 'complet' => 'Rapport complet'];
$type = isset($types[$_GET['type'] ?? '']) ? $_GET['type'] : 'complet';
$to = eb_valid_date($_GET['to'] ?? null);
$from = eb_valid_date($_GET['from'] ?? null, $to);
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
if ((strtotime($to) - strtotime($from)) / 86400 > 366) {
    http_response_code(400);
    exit('La période ne peut pas dépasser un an.');
}
$sections = [];
if ($type === 'presence' || $type === 'complet') {
    $rows = [];
    $days = array_keys(eb_presence_history($pdo, $from, $to));
    if ($from === $to && !$days) {
        $days = [$from];
    }
    $labels = ['present' => 'Présent', 'absent' => 'Absent', 'pending' => 'Non badgé'];
    foreach ($days as $d) {
        foreach (eb_presence_report($pdo, $d)['children'] as $c) {
            $rows[] = [date('d/m/Y', strtotime($d)), $c['name'], $c['classe'], $c['bus'], $c['heureMontee'] ?: '-', $c['heureDescente'] ?: '-', $labels[$c['status']]];
        }
    }
    $sections[] = ['Présence', ['Date', 'Élève', 'Classe', 'Bus', 'Montée', 'Descente', 'Statut'], $rows];
}
if ($type === 'eco' || $type === 'complet') {
    $rows = [];
    foreach (eb_eco_report($pdo, $from, $to) as $r) {
        $rows[] = ['Bus ' . $r['numbus'], $r['chauffeur'] ?: '-', $r['distance_km'], $r['vitesse_moy'] ?? '-', $r['vitesse_max'] ?? '-', $r['exces'], $r['accelerations'], $r['freinages'], $r['score'] ?? '-'];
    }
    $sections[] = ['Éco-conduite', ['Bus', 'Chauffeur', 'Distance (km)', 'Vit. moy.', 'Vit. max.', 'Excès', 'Accél. brusques', 'Freinages brusques', 'Score /100'], $rows];
}
if ($type === 'education' || $type === 'complet') {
    $rows = [];
    foreach (eb_education_report($pdo, $from, $to) as $r) {
        $rows[] = [trim($r['prenomeleve'] . ' ' . $r['nomeleve']), $r['classe'], $r['assignes'], $r['quiz_completes'], $r['avg_score_pct'] !== null ? round($r['avg_score_pct']) . ' %' : '-', round($r['temps_min'], 1)];
    }
    $sections[] = ['Suivi pédagogique', ['Élève', 'Classe', 'Quiz assignés', 'Quiz terminés', 'Score moyen', 'Lecture (min)'], $rows];
}
$name = "edubus_{$type}_{$from}_{$to}";
if (($_GET['format'] ?? 'pdf') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$name.csv\"");
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // accents corrects dans Excel
    // Une cellule commençant par = + - @ serait exécutée comme une formule par Excel
    $safe = static fn($v) => is_string($v) && strlen($v) > 1 && preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : (is_float($v) ? str_replace('.', ',', (string)$v) : $v);
    foreach ($sections as $i => [$title, $head, $rows]) {
        if (count($sections) > 1) {
            fputcsv($out, [$title], ';');
        }
        fputcsv($out, $head, ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map($safe, $r), ';');
        }
        if ($i < count($sections) - 1) {
            fwrite($out, "\n");
        }
    }
    exit;
}
$pdf = eb_report_pdf('EduBus — ' . $types[$type], $from === $to ? 'Journée du ' . date('d/m/Y', strtotime($from)) : 'Du ' . date('d/m/Y', strtotime($from)) . ' au ' . date('d/m/Y', strtotime($to)), $sections);
header('Content-Type: application/pdf');
header("Content-Disposition: attachment; filename=\"$name.pdf\"");
header('Content-Length: ' . strlen($pdf));
echo $pdf;
