<?php
/** Indicateurs partagés par le tableau de bord, les statistiques et les exports. */
require_once __DIR__ . '/gps.php';
require_once __DIR__ . '/presence.php';

function eb_line(string $label, array $data, string $color): array {
    return ['label' => $label, 'data' => $data, 'borderColor' => $color, 'backgroundColor' => $color . '22', 'fill' => true, 'tension' => .3, 'pointRadius' => 3];
}

function eb_bar(string $label, array $data, $color): array {
    return ['label' => $label, 'data' => $data, 'backgroundColor' => $color, 'borderRadius' => 6, 'maxBarThickness' => 60];
}

function eb_chart_presence(PDO $pdo, string $from, string $to): array {
    $h = eb_presence_history($pdo, $from, $to);
    return ['type' => 'bar', 'labels' => array_map(static fn($d) => date('d/m', strtotime($d)), array_keys($h)), 'datasets' => [
        eb_bar('Présents', array_column($h, 'present'), '#10b981'), eb_bar('Absents', array_column($h, 'absent'), '#ef4444'),
    ]];
}

function eb_presence_rate(array $history): ?int {
    $p = array_sum(array_column($history, 'present'));
    $t = $p + array_sum(array_column($history, 'absent'));
    return $t ? (int)round(100 * $p / $t) : null;
}

/** Suivi pédagogique par élève. */
function eb_education_report(PDO $pdo, string $from, string $to): array {
    $s = $pdo->prepare("SELECT e.idEleve, e.nomeleve, e.prenomeleve, e.classe,
            (SELECT COUNT(*) FROM quiz_assignments q WHERE q.idEleve = e.idEleve) AS assignes,
            COALESCE(q.n, 0) AS quiz_completes, q.pct AS avg_score_pct, COALESCE(c.t, 0) AS temps_min
        FROM eleve e
        LEFT JOIN (SELECT idEleve, COUNT(*) n, AVG(IF(total > 0, 100 * score / total, NULL)) pct FROM quiz_assignments
                   WHERE status = 'completed' AND completed_at >= ? AND completed_at < DATE_ADD(?, INTERVAL 1 DAY) GROUP BY idEleve) q ON q.idEleve = e.idEleve
        LEFT JOIN (SELECT idEleve, SUM(tempsConsulteMin) t FROM consultation_cours
                   WHERE dateConsultation >= ? AND dateConsultation < DATE_ADD(?, INTERVAL 1 DAY) GROUP BY idEleve) c ON c.idEleve = e.idEleve
        ORDER BY quiz_completes DESC, avg_score_pct DESC, temps_min DESC");
    $s->execute([$from, $to, $from, $to]);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}
