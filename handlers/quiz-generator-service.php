<?php
/**
 * Service to encapsulate the quiz generation via Python AI script.
 */

function generate_quiz_from_file(PDO $pdo, int $idCours, int $n = 8, array $additionalConfig = []): array {
    if ($idCours <= 0) {
        return ['success' => false, 'message' => 'idCours invalide'];
    }
    if ($n < 1) $n = 1;
    if ($n > 30) $n = 30;

    try {
        $stmt = $pdo->prepare('SELECT idCours, titre, typeContenu, fichier FROM cours WHERE idCours = :id LIMIT 1');
        $stmt->execute([':id' => $idCours]);
        $cours = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cours) {
             return ['success' => false, 'message' => 'Cours introuvable'];
        }

        $fileName = (string)($cours['fichier'] ?? '');
        if ($fileName === '') {
            return ['success' => false, 'message' => 'Aucun fichier associé à ce cours'];
        }

        $uploadsDir = realpath(__DIR__ . '/../uploads/cours');
        if (!$uploadsDir) {
            return ['success' => false, 'message' => 'Dossier uploads/cours introuvable'];
        }

        $fullPath = realpath($uploadsDir . DIRECTORY_SEPARATOR . $fileName);
        if (!$fullPath || strpos($fullPath, $uploadsDir) !== 0 || !is_file($fullPath)) {
            return ['success' => false, 'message' => 'Fichier introuvable sur le serveur'];
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $supported = ['pdf', 'txt', 'md', 'pptx'];
        if (!in_array($ext, $supported, true)) {
            return [
                'success' => false,
                'message' => 'Type de fichier non supporté pour la génération AI. Supportés: PDF, TXT, MD, PPTX. (Vidéo/audio nécessitent une transcription)'
            ];
        }

        $python = getenv('EDUBUS_PYTHON') ?: 'python';
        $script = realpath(__DIR__ . '/../ai/quiz_generator_v2.py');
        if (!$script || !is_file($script)) {
            return ['success' => false, 'message' => 'Script AI introuvable'];
        }

        // Optional LLM configuration (OpenAI-compatible)
        $llmConfig = [
            'provider' => 'openai',
            'apiKey' => null,
            'model' => null,
            'baseUrl' => null,
            'siteUrl' => null,
            'appName' => null,
            'mode' => 'auto',
        ];
        
        $llmConfigFile = __DIR__ . '/../config/llm.php';
        if (file_exists($llmConfigFile)) {
            $local = require $llmConfigFile;
            if (is_array($local)) {
                $llmConfig = array_merge($llmConfig, $local);
            }
        }
        
        // Merge arbitrary overrides
        if (!empty($additionalConfig['mode']) && in_array(strtolower($additionalConfig['mode']), ['auto', 'llm', 'heuristic'], true)) {
            $llmConfig['mode'] = strtolower($additionalConfig['mode']);
        }
        if (!empty($additionalConfig['model']) && is_string($additionalConfig['model'])) {
            $llmConfig['model'] = trim($additionalConfig['model']);
        }

        $cmd = escapeshellarg($python) . ' ' . escapeshellarg($script)
            . ' --file ' . escapeshellarg($fullPath)
            . ' --n ' . (int)$n
            . ' --mode ' . escapeshellarg((string)($llmConfig['mode'] ?? 'auto'));

        if (!empty($llmConfig['model'])) {
            $cmd .= ' --model ' . escapeshellarg((string)$llmConfig['model']);
        }
        if (!empty($llmConfig['baseUrl'])) {
            $cmd .= ' --base-url ' . escapeshellarg((string)$llmConfig['baseUrl']);
        }

        $tmpOut = tempnam(sys_get_temp_dir(), 'quiz_out_');
        $tmpErr = tempnam(sys_get_temp_dir(), 'quiz_err_');

        $procEnv = getenv();
        if (!is_array($procEnv)) {
            $procEnv = [];
        }
        $procEnv['PYTHONIOENCODING'] = 'utf-8';

        if (!empty($llmConfig['apiKey'])) {
            if (!empty($llmConfig['provider'])) {
                $procEnv['EDUBUS_LLM_PROVIDER'] = (string)$llmConfig['provider'];
            }
            $procEnv['EDUBUS_OPENAI_API_KEY'] = (string)$llmConfig['apiKey'];
            if (!empty($llmConfig['model'])) {
                $procEnv['EDUBUS_OPENAI_MODEL'] = (string)$llmConfig['model'];
            }
            if (!empty($llmConfig['baseUrl'])) {
                $procEnv['EDUBUS_OPENAI_BASE_URL'] = (string)$llmConfig['baseUrl'];
            }

            if (!empty($llmConfig['siteUrl'])) {
                $procEnv['EDUBUS_OPENROUTER_SITE_URL'] = (string)$llmConfig['siteUrl'];
            }
            if (!empty($llmConfig['appName'])) {
                $procEnv['EDUBUS_OPENROUTER_APP_NAME'] = (string)$llmConfig['appName'];
            }
            if (array_key_exists('reasoning', $llmConfig)) {
                $procEnv['EDUBUS_OPENROUTER_REASONING'] = ((bool)$llmConfig['reasoning'] ? '1' : '0');
            }
        }

        // On Windows, redirecting to file avoids pipe 4096 buffer limits
        $fullCmd = $cmd . ' > ' . escapeshellarg($tmpOut) . ' 2> ' . escapeshellarg($tmpErr);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'], // not used directly but needed for proc_open
            2 => ['pipe', 'w'],
        ];

        $proc = proc_open($fullCmd, $descriptors, $pipes, realpath(__DIR__ . '/..'), $procEnv);
        if (!is_resource($proc)) {
            return ['success' => false, 'message' => 'Impossible de lancer Python'];
        }

        fclose($pipes[0]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $deadline = microtime(true) + 70.0;
        $running = true;

        while ($running && microtime(true) < $deadline) {
            $status = proc_get_status($proc);
            $running = $status['running'];
            if ($running) {
                usleep(200000); // 200ms
            }
        }

        if ($running) {
            proc_terminate($proc);
            proc_close($proc);
            $stderr = file_exists($tmpErr) ? file_get_contents($tmpErr) : '';
            error_log('quiz-generate timeout: ' . $cmd . ' stderr=' . $stderr);
            @unlink($tmpOut);
            @unlink($tmpErr);
            return [
                'success' => false,
                'message' => 'Génération AI trop lente ou bloquée. Réessayez ou réduisez le nombre de questions.',
                'debug' => [
                    'timeout' => true,
                    'stdout' => '',
                    'stderr' => $stderr ? substr($stderr, 0, 500) : '',
                ],
            ];
        }

        $code = proc_close($proc);

        $stdout = file_exists($tmpOut) ? file_get_contents($tmpOut) : '';
        $stderr = file_exists($tmpErr) ? file_get_contents($tmpErr) : '';

        @unlink($tmpOut);
        @unlink($tmpErr);

        // check timeout via simple heuristic
        if ($code === -1 || $stdout === false || trim($stdout) === '') {
             return [
                 'success' => false,
                 'message' => 'Génération AI échouée (Timeout ou crash).',
                 'debug' => ['exit_code' => $code, 'stderr' => $stderr],
             ];
        }

        $parsed = json_decode($stdout, true);
        if (!is_array($parsed)) {
            error_log('quiz-generate invalid JSON: exit=' . $code . ' stdout=' . substr((string)$stdout, 0, 500) . ' stderr=' . substr((string)$stderr, 0, 500));
            return [
                'success' => false,
                'message' => 'Réponse AI invalide',
                'debug' => ['exit_code' => $code, 'stderr' => $stderr, 'stdout' => $stdout],
            ];
        }

        if (!empty($parsed['success']) && isset($parsed['quiz'])) {
            // attach course context
            $parsed['quiz']['meta'] = $parsed['quiz']['meta'] ?? [];
            $parsed['quiz']['meta']['idCours'] = (int)$cours['idCours'];
            $parsed['quiz']['meta']['cours_titre'] = (string)($cours['titre'] ?? '');
            return $parsed;
        }

        // pass-through error
        $message = $parsed['error'] ?? ('Erreur AI (code ' . $code . ')');
        return [
            'success' => false,
            'message' => (string)$message,
            'debug' => $stderr ? ['stderr' => $stderr] : null,
        ];

    } catch (PDOException $e) {
        error_log('quiz-generate db error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur base de données'];
    } catch (Throwable $e) {
        error_log('quiz-generate unexpected error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}
