<?php
/**
 * Alerts API - store and fetch driver alerts
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_device_or_admin();

function normalizeLevel(string $level): string {
    $level = strtolower(trim($level));
    if (!in_array($level, ['info', 'warning', 'critical'], true)) {
        return 'warning';
    }
    return $level;
}

function parseCreatedAt(?string $input): ?string {
    if (!$input) {
        return null;
    }
    try {
        $dt = new DateTime($input);
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $dt->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_alert') {
            $title = trim($_POST['title'] ?? 'Alerte conducteur');
            $message = trim($_POST['message'] ?? '');
            $level = normalizeLevel($_POST['level'] ?? 'warning');
            $source = trim($_POST['source'] ?? 'driver/alert');
            $createdAt = parseCreatedAt($_POST['created_at'] ?? ($_POST['timestamp'] ?? null));

            if ($message === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Message vide']);
                exit;
            }

            // Le tableau de bord et la page Alertes reçoivent le même message MQTT, et la caméra
            // le répète tant que les yeux restent fermés : une seule alerte par minute.
            $dup = $pdo->prepare("SELECT id FROM alerts WHERE source = :s AND title = :t AND read_at IS NULL
                                  AND ABS(TIMESTAMPDIFF(SECOND, created_at, :d)) < 60 ORDER BY id DESC LIMIT 1");
            $dup->execute([':s' => $source, ':t' => $title, ':d' => $createdAt ?? date('Y-m-d H:i:s')]);
            if ($existing = $dup->fetchColumn()) {
                echo json_encode(['success' => true, 'alert_id' => $existing, 'duplicate' => true]);
                exit;
            }

            if ($createdAt) {
                $stmt = $pdo->prepare(
                    "INSERT INTO alerts (title, message, level, source, created_at)\n" .
                    "VALUES (:title, :message, :level, :source, :created_at)"
                );
                $result = $stmt->execute([
                    ':title' => $title,
                    ':message' => $message,
                    ':level' => $level,
                    ':source' => $source,
                    ':created_at' => $createdAt,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO alerts (title, message, level, source)\n" .
                    "VALUES (:title, :message, :level, :source)"
                );
                $result = $stmt->execute([
                    ':title' => $title,
                    ':message' => $message,
                    ':level' => $level,
                    ':source' => $source,
                ]);
            }

            if ($result) {
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'alert_id' => $pdo->lastInsertId(),
                    'created_at' => $createdAt ?? date('Y-m-d H:i:s')
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Erreur lors de la sauvegarde']);
            }
        } elseif ($action === 'get_alerts') {
            $limitRaw = $_POST['limit'] ?? ($_GET['limit'] ?? 100);
            $limit = (int)$limitRaw;
            if ($limit <= 0) $limit = 100;
            if ($limit > 1000) $limit = 1000;

            $includeRead = isset($_POST['includeRead']) ? (int)$_POST['includeRead'] : (int)($_GET['includeRead'] ?? 1);
            if ($includeRead) {
                $stmt = $pdo->prepare(
                    "SELECT id, title, message, level, source, created_at, read_at\n" .
                    "FROM alerts\n" .
                    "ORDER BY created_at DESC\n" .
                    "LIMIT :limit"
                );
            } else {
                $stmt = $pdo->prepare(
                    "SELECT id, title, message, level, source, created_at, read_at\n" .
                    "FROM alerts\n" .
                    "WHERE read_at IS NULL\n" .
                    "ORDER BY created_at DESC\n" .
                    "LIMIT :limit"
                );
            }

            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'alerts' => $alerts,
                'count' => count($alerts)
            ]);
        } elseif ($action === 'mark_read') {
            $stmt = $pdo->prepare("UPDATE alerts SET read_at = NOW() WHERE read_at IS NULL");
            $stmt->execute();

            echo json_encode([
                'success' => true,
                'updated' => $stmt->rowCount()
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Action inconnue']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Erreur base de donnees',
            'details' => 'Une erreur est survenue'
        ]);
        error_log('Alerts handler error: ' . $e->getMessage());
    }
    exit;
}

eb_json(['success' => false, 'error' => 'Méthode non autorisée'], 405);
