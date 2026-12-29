<?php
/** Géofencing éducatif : détection d'un monument et génération du cours PDF + quiz. */
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/pdf.php';

/** Monument le plus proche dont le rayon contient la position (avec 'distance_km'), ou null. */
function eb_find_monument(PDO $pdo, float $lat, float $lng): ?array {
    $best = null;
    foreach ($pdo->query('SELECT * FROM monument_tunisie') as $m) {
        $d = eb_haversine($lat, $lng, (float)$m['latitude'], (float)$m['longitude']);
        if ($d <= (float)$m['rayon_detection_km'] && ($best === null || $d < $best['distance_km'])) {
            $best = $m + ['distance_km' => $d];
        }
    }
    return $best;
}

function eb_nearest_monument(PDO $pdo, float $lat, float $lng): ?array {
    $best = null;
    foreach ($pdo->query('SELECT id, nom, latitude, longitude FROM monument_tunisie') as $m) {
        $d = eb_haversine($lat, $lng, (float)$m['latitude'], (float)$m['longitude']);
        if ($best === null || $d < $best['distance_km']) {
            $best = $m + ['distance_km' => $d];
        }
    }
    return $best;
}

function eb_gemini(string $prompt, bool $json = false): string {
    $cfg = eb_config('llm');
    $key = (string)($cfg['apiKey'] ?? '');
    if ($key === '' || getenv('EDUBUS_OFFLINE') || ($cfg['provider'] ?? 'gemini') !== 'gemini') {
        throw new RuntimeException('Gemini non configuré');
    }
    $payload = ['contents' => [['parts' => [['text' => $prompt]]]]];
    if ($json) {
        $payload['generationConfig'] = ['responseMimeType' => 'application/json'];
    }
    foreach ([0, 4, 10] as $wait) {
        sleep($wait);
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($cfg['model'] ?? 'gemini-2.5-flash') . ':generateContent');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $key],
            CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 90,
        ]);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $text = json_decode((string)$resp, true)['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($code === 200 && is_string($text) && trim($text) !== '') {
            return trim($text);
        }
        if ($code !== 429 && $code !== 503) {
            break;
        }
    }
    throw new RuntimeException($err !== '' ? "Gemini injoignable : $err" : "Gemini HTTP $code");
}

function eb_ai_course(string $nom): array {
    $text = eb_gemini("Agis comme un professeur d'histoire-géographie tunisien.\n"
        . "Génère un cours éducatif détaillé, adapté à des élèves, sur le monument « $nom » en Tunisie.\n"
        . "Format attendu (respecte EXACTEMENT ce format, sans markdown) :\n"
        . "Titre: [Titre du cours]\nDescription: [Un résumé court en 2 phrases]\nContenu: [Le contenu détaillé, structuré en sections]");
    $titre = $nom;
    $desc = "Cours sur $nom";
    $body = [];
    foreach (explode("\n", $text) as $line) {
        $plain = trim(str_replace('**', '', $line));
        if (stripos($plain, 'Titre:') === 0) {
            $titre = trim(substr($plain, 6)) ?: $nom;
        } elseif (stripos($plain, 'Description:') === 0) {
            $desc = trim(substr($plain, 12)) ?: $desc;
        } else {
            $body[] = stripos($plain, 'Contenu:') === 0 ? trim(substr($plain, 8)) : $line;
        }
    }
    $contenu = trim(implode("\n", $body));
    if (mb_strlen($contenu) < 100) {
        throw new RuntimeException('Cours IA trop court');
    }
    $quiz = eb_gemini("Voici un cours :\n$contenu\n\nEn te basant uniquement sur ce cours, génère un quiz QCM de 7 questions en français.\n"
        . "Renvoie UNIQUEMENT un tableau JSON valide :\n"
        . '[{"question":"...","options":["...","...","...","..."],"reponse_correcte":"texte exact de la bonne option","explanation":"courte explication"}]', true);
    $quiz = preg_replace(['/^```(?:json)?\s*/i', '/```\s*$/'], '', trim($quiz));
    $questions = eb_quiz_questions($quiz);
    if (count($questions) < 3) {
        throw new RuntimeException('Quiz IA invalide');
    }
    return ['titre' => $titre, 'description' => $desc, 'contenu' => $contenu, 'questions' => $questions, 'source' => 'ia'];
}

/** Cours de secours sans IA : uniquement des informations présentes en base, rien d'inventé. */
function eb_local_course(PDO $pdo, array $m): array {
    $nom = $m['nom'];
    $gouv = trim((string)$m['gouvernorat']);
    $desc = trim((string)$m['description']);
    $voisins = $pdo->prepare('SELECT nom FROM monument_tunisie WHERE gouvernorat = ? AND id <> ? ORDER BY nom LIMIT 6');
    $voisins->execute([$gouv, $m['id']]);
    $voisins = $gouv !== '' ? $voisins->fetchAll(PDO::FETCH_COLUMN) : [];
    $contenu = "$nom est un site d'intérêt culturel situé en Tunisie" . ($gouv !== '' ? ", dans le gouvernorat de $gouv" : '') . ".\n"
        . ($desc !== '' ? "$desc\n" : '')
        . sprintf("Localisation : latitude %.4f, longitude %.4f.\n", $m['latitude'], $m['longitude'])
        . ($voisins ? "Autres sites à découvrir dans la même région : " . implode(', ', $voisins) . ".\n" : '')
        . "À observer pendant la visite : les matériaux utilisés, la forme générale du site, son emplacement et les détails décoratifs. Notez vos observations et comparez-les avec celles de vos camarades.";

    $pick = static function (PDO $pdo, string $col, string $not, int $n): array {
        $s = $pdo->prepare("SELECT DISTINCT $col FROM monument_tunisie WHERE $col IS NOT NULL AND $col <> '' AND $col <> ? ORDER BY RAND() LIMIT $n");
        $s->execute([$not]);
        return $s->fetchAll(PDO::FETCH_COLUMN);
    };
    $q = static function (string $question, string $good, array $bad, string $why): array {
        $c = array_merge([$good], $bad);
        shuffle($c);
        return ['type' => 'mcq', 'question' => $question, 'choices' => $c, 'answer_index' => array_search($good, $c, true), 'explanation' => $why];
    };
    $questions = [
        $q('Dans quel pays se trouve « ' . $nom . ' » ?', 'Tunisie', ['Algérie', 'Maroc', 'Égypte'], "$nom se trouve en Tunisie."),
        $q('Près de quel site le bus vient-il de passer ?', $nom, $pick($pdo, 'nom', $nom, 3), "Le bus est passé à proximité de $nom."),
    ];
    if ($gouv !== '') {
        $questions[] = $q("Dans quel gouvernorat se trouve « $nom » ?", $gouv, $pick($pdo, 'gouvernorat', $gouv, 3), "$nom se trouve dans le gouvernorat de $gouv.");
        if ($voisins) {
            $s = $pdo->prepare("SELECT nom FROM monument_tunisie WHERE gouvernorat <> ? AND gouvernorat NOT LIKE ? ORDER BY RAND() LIMIT 3");
            $s->execute([$gouv, "%$gouv%"]);
            $questions[] = $q("Quel autre site se trouve aussi dans le gouvernorat de $gouv ?", $voisins[0], $s->fetchAll(PDO::FETCH_COLUMN), "$voisins[0] est aussi dans le gouvernorat de $gouv.");
        }
    }
    return ['titre' => "Découverte : $nom", 'description' => $desc !== '' ? $desc : "Présentation de $nom" . ($gouv !== '' ? " ($gouv)" : ''),
            'contenu' => $contenu, 'questions' => $questions, 'source' => 'local'];
}

/**
 * Génère cours + quiz pour un monument et l'assigne à tous les élèves.
 * Un verrou évite deux générations simultanées pour le même monument.
 */
function eb_generate_for_monument(PDO $pdo, array $m, bool $force = false): array {
    $lock = 'edubus_geo_' . $m['id'];
    $s = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $s->execute([$lock]);
    if ((int)$s->fetchColumn() !== 1) {
        return ['success' => false, 'generated' => false, 'message' => "Génération déjà en cours pour « {$m['nom']} »."];
    }
    $path = null;
    try {
        $s = $pdo->prepare('SELECT cours_genere FROM monument_tunisie WHERE id = ?');
        $s->execute([$m['id']]);
        if (!$force && (int)$s->fetchColumn() === 1) {
            return ['success' => false, 'generated' => false, 'already' => true, 'monument' => $m['nom'],
                    'message' => "Le cours pour « {$m['nom']} » a déjà été généré. Cochez « Régénérer » pour en créer un nouveau."];
        }
        $warning = null;
        try {
            $c = eb_ai_course($m['nom']);
        } catch (Throwable $e) {
            error_log('[geofencing] ' . $e->getMessage());
            $warning = $e->getMessage();
            $c = eb_local_course($pdo, $m);
        }
        $dir = __DIR__ . '/../uploads/cours/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('Dossier uploads/cours inaccessible');
        }
        $slug = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $m['nom'])), '_') ?: 'monument';
        $file = substr($slug, 0, 80) . '_' . date('Ymd_His') . '.pdf';
        $path = $dir . $file;
        if (file_put_contents($path, eb_course_pdf($c['titre'], $c['description'], $c['contenu'])) === false) {
            throw new RuntimeException("Impossible d'écrire le PDF");
        }

        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO cours (titre, description, typeContenu, fichier, dateAjout) VALUES (?, ?, 'pdf', ?, NOW())")
            ->execute([mb_substr($c['titre'], 0, 150), $c['description'], $file]);
        $idCours = (int)$pdo->lastInsertId();
        $titreQuiz = mb_substr('Quiz : ' . $m['nom'], 0, 150);
        $pdo->prepare("INSERT INTO quiz (idCours, titre, description, questions_json, status, created_at) VALUES (?, ?, ?, ?, 'published', NOW())")
            ->execute([$idCours, $titreQuiz, 'Testez vos connaissances sur ' . $m['nom'],
                       json_encode(['title' => $titreQuiz, 'questions' => $c['questions']], JSON_UNESCAPED_UNICODE)]);
        $idQuiz = (int)$pdo->lastInsertId();
        $s = $pdo->prepare("INSERT IGNORE INTO quiz_assignments (idQuiz, idEleve, status, assigned_at) SELECT ?, idEleve, 'assigned', NOW() FROM eleve");
        $s->execute([$idQuiz]);
        $n = $s->rowCount();
        $pdo->prepare('UPDATE monument_tunisie SET cours_genere = 1 WHERE id = ?')->execute([$m['id']]);
        $pdo->commit();
        return ['success' => true, 'generated' => true, 'monument' => $m['nom'], 'source' => $c['source'], 'warning' => $warning,
                'id_cours' => $idCours, 'cours_titre' => $c['titre'], 'id_quiz' => $idQuiz, 'questions' => count($c['questions']), 'eleves_assigned' => $n,
                'message' => "Cours et quiz générés pour « {$m['nom']} » et assignés à $n élève(s)."
                    . ($c['source'] === 'local' ? ' IA indisponible : contenu simplifié à partir de la base.' : '')];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($path && is_file($path)) {
            @unlink($path);
        }
        error_log('[geofencing] ' . $e->getMessage());
        return ['success' => false, 'generated' => false, 'message' => 'La génération du cours a échoué.'];
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}
