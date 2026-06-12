-- Messages Table for EduBus MQTT Messagerie
-- Run this SQL to create the messages table for storing chat messages

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `message_uid` VARCHAR(191) NULL COMMENT 'Unique message id for dedup/history',
  `sender` VARCHAR(255) NOT NULL COMMENT 'Username of message sender',
  `text` LONGTEXT NOT NULL COMMENT 'Message content',
  `topic` VARCHAR(100) NOT NULL DEFAULT 'edubus/chat' COMMENT 'MQTT topic',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Message timestamp',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_message_uid (`message_uid`),
  INDEX idx_topic (topic),
  INDEX idx_created_at (created_at),
  INDEX idx_sender (sender)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: Add indexes for performance
CREATE INDEX idx_topic_date ON messages(topic, created_at DESC);

-- If your table already exists (created before message_uid was added), run:
-- ALTER TABLE messages ADD COLUMN message_uid VARCHAR(191) NULL;
-- ALTER TABLE messages ADD UNIQUE KEY uniq_message_uid (message_uid);
