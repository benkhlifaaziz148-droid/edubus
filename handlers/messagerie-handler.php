<?php
/**
 * Messagerie Handler - Store and retrieve messages
 * Handles MQTT message persistence in database
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

function ensureMessagesSchema(PDO $pdo): void {
    // Create base table if missing
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `messages` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `message_uid` VARCHAR(191) NULL COMMENT 'Unique message id for dedup/history',
            `sender` VARCHAR(255) NOT NULL COMMENT 'Username of message sender',
            `text` LONGTEXT NOT NULL COMMENT 'Message content',
            `topic` VARCHAR(100) NOT NULL DEFAULT 'edubus/chat' COMMENT 'MQTT topic',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Message timestamp',
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_topic (topic),
            INDEX idx_created_at (created_at),
            INDEX idx_sender (sender)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Ensure message_uid column exists (older installs)
    $hasUidCol = false;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'message_uid'");
        $hasUidCol = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $hasUidCol = false;
    }
    if (!$hasUidCol) {
        try {
            $pdo->exec("ALTER TABLE messages ADD COLUMN message_uid VARCHAR(191) NULL COMMENT 'Unique message id for dedup/history'");
        } catch (PDOException $e) {
            // ignore if cannot alter
        }
    }

    // Ensure unique index on message_uid (best effort)
    try {
        $idx = $pdo->query("SHOW INDEX FROM messages WHERE Key_name = 'uniq_message_uid'");
        $hasIdx = (bool)$idx->fetch(PDO::FETCH_ASSOC);
        if (!$hasIdx) {
            $pdo->exec("ALTER TABLE messages ADD UNIQUE KEY uniq_message_uid (message_uid)");
        }
    } catch (PDOException $e) {
        // ignore if cannot add (e.g., duplicates already exist)
    }
}

function messagesTableHasUid(PDO $pdo): bool {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'message_uid'");
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return false;
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    try {
        // Make persistence work out-of-the-box
        ensureMessagesSchema($pdo);

        if ($action === 'send_message') {
            // Store message in database
            $sender = mb_substr(trim((string)($_POST['sender'] ?? '')) ?: 'Admin', 0, 255);
            $text = trim($_POST['text'] ?? '');
            $topic = $_POST['topic'] ?? 'edubus/chat';
            $messageId = $_POST['message_id'] ?? null;
            $clientTimestamp = $_POST['timestamp'] ?? null;
            
            if ($text === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Message vide']);
                exit;
            }

            $hasUid = messagesTableHasUid($pdo);
            $messageUid = $messageId ? mb_substr((string)$messageId, 0, 191) : null;

            // Preferred dedup: by message_uid when available
            if ($hasUid && $messageUid) {
                try {
                    $dedupStmt = $pdo->prepare("SELECT id FROM messages WHERE message_uid = :uid LIMIT 1");
                    $dedupStmt->execute([':uid' => $messageUid]);
                    $existingId = $dedupStmt->fetchColumn();
                    if ($existingId) {
                        http_response_code(200);
                        echo json_encode([
                            'success' => true,
                            'message_id' => $existingId,
                            'dedup' => true
                        ]);
                        exit;
                    }
                } catch (PDOException $e) {
                    // continue to insert
                }
            }
            
            // Insert into messages table (backward compatible)
            if ($hasUid) {
                $stmt = $pdo->prepare(
                    "INSERT IGNORE INTO messages (message_uid, sender, text, topic, created_at)
                     VALUES (:message_uid, :sender, :text, :topic, NOW())"
                );
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO messages (sender, text, topic, created_at)
                     VALUES (:sender, :text, :topic, NOW())"
                );
            }
            
            $params = [
                ':sender' => $sender,
                ':text' => $text,
                ':topic' => $topic
            ];
            if ($hasUid) {
                $params[':message_uid'] = $messageUid;
            }

            $result = $stmt->execute($params);
            
            if ($result) {
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'message_id' => $pdo->lastInsertId(),
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Erreur lors de la sauvegarde']);
            }
        } 
        elseif ($action === 'get_messages') {
            // Retrieve recent messages
            $topic = $_POST['topic'] ?? ($_GET['topic'] ?? 'edubus/chat');
            $limitRaw = $_POST['limit'] ?? ($_GET['limit'] ?? 50);
            $limit = (int)$limitRaw;
            if ($limit <= 0) $limit = 50;
            if ($limit > 1000) $limit = 1000;
            
            $hasUid = messagesTableHasUid($pdo);
            $selectUid = $hasUid ? ', message_uid' : '';
            $stmt = $pdo->prepare(
                "SELECT id{$selectUid}, sender, text, topic, created_at
                 FROM messages
                 WHERE topic = :topic
                 ORDER BY created_at DESC
                 LIMIT :limit"
            );
            
            $stmt->bindValue(':topic', $topic);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Reverse to get chronological order
            $messages = array_reverse($messages);
            
            echo json_encode([
                'success' => true,
                'messages' => $messages,
                'count' => count($messages)
            ]);
        }
        elseif ($action === 'delete_messages') {
            // Clear old messages or all messages
            $topic = $_POST['topic'] ?? 'edubus/chat';
            $deleteAll = isset($_POST['delete_all']) && ($_POST['delete_all'] === '1' || $_POST['delete_all'] === true);
            
            if ($deleteAll) {
                // Delete all messages for the topic
                $stmt = $pdo->prepare(
                    "DELETE FROM messages WHERE topic = :topic"
                );
                $stmt->bindParam(':topic', $topic);
            } else {
                // Delete old messages by days
                $days = max(1, (int)($_POST['days'] ?? 7)); // 0 ou une valeur non numérique effacerait tout
                $stmt = $pdo->prepare(
                    "DELETE FROM messages 
                     WHERE topic = :topic AND created_at < DATE_SUB(NOW(), INTERVAL :days DAY)"
                );
                $stmt->bindParam(':topic', $topic);
                $stmt->bindParam(':days', $days, PDO::PARAM_INT);
            }
            
            $result = $stmt->execute();
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => "Messages supprimés avec succès"
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Erreur lors de la suppression']);
            }
        }
        else {
            http_response_code(400);
            echo json_encode(['error' => 'Action inconnue']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Erreur base de données',
            'details' => 'Une erreur est survenue'
        ]);
        error_log('Messagerie handler error: ' . $e->getMessage());
    }
    exit;
}

// If we get here without handling the request, return 405
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
