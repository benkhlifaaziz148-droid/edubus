<?php
/**
 * Ensures database schema matches what the admin dashboard expects.
 * Safe to run on every request — uses CREATE IF NOT EXISTS / idempotent ALTER.
 */
function ensure_edubus_schema(PDO $pdo): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    // La dernière migration sert de marqueur : une base à jour ne coûte qu'une requête.
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES
                             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_edubus_v2'");
        if ((int)$stmt->fetchColumn() === 1) {
            return;
        }
    } catch (PDOException $e) {
        error_log('Schema check warning: ' . $e->getMessage());
    }

    $migrations = [
        "CREATE TABLE IF NOT EXISTS `messages` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `message_uid` VARCHAR(191) NULL,
          `sender` VARCHAR(255) NOT NULL,
          `text` LONGTEXT NOT NULL,
          `topic` VARCHAR(100) NOT NULL DEFAULT 'edubus/chat',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY `uniq_message_uid` (`message_uid`),
          INDEX `idx_topic` (`topic`),
          INDEX `idx_created_at` (`created_at`),
          INDEX `idx_sender` (`sender`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `monument_tunisie` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `nom` VARCHAR(255) NOT NULL,
          `gouvernorat` VARCHAR(100) DEFAULT NULL,
          `latitude` DECIMAL(10, 8) NOT NULL,
          `longitude` DECIMAL(11, 8) NOT NULL,
          `description` TEXT DEFAULT NULL,
          `rayon_detection_km` DECIMAL(5, 2) DEFAULT 1.5,
          `cours_genere` TINYINT(1) DEFAULT 0,
          `date_ajout` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `quiz` (
          `idQuiz` INT(11) NOT NULL AUTO_INCREMENT,
          `idCours` INT(11) NULL,
          `titre` VARCHAR(150) NOT NULL,
          `description` TEXT NULL,
          `questions_json` LONGTEXT NOT NULL,
          `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`idQuiz`),
          KEY `idx_quiz_idCours` (`idCours`),
          KEY `idx_quiz_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `quiz_assignments` (
          `idAssignment` INT(11) NOT NULL AUTO_INCREMENT,
          `idQuiz` INT(11) NOT NULL,
          `idEleve` INT(11) NOT NULL,
          `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `status` ENUM('assigned','completed') NOT NULL DEFAULT 'assigned',
          PRIMARY KEY (`idAssignment`),
          UNIQUE KEY `uniq_quiz_eleve` (`idQuiz`,`idEleve`),
          KEY `idx_assignments_eleve` (`idEleve`),
          KEY `idx_assignments_quiz` (`idQuiz`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `alerts` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `title` VARCHAR(150) NOT NULL,
          `message` TEXT NOT NULL,
          `level` ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
          `source` VARCHAR(50) DEFAULT NULL,
          `related_id` INT DEFAULT NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `read_at` DATETIME DEFAULT NULL,
          INDEX `idx_alerts_level` (`level`),
          INDEX `idx_alerts_created` (`created_at`),
          INDEX `idx_alerts_read` (`read_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `trajet` (
          `idTrajet` INT(11) NOT NULL AUTO_INCREMENT,
          `nomTrajet` VARCHAR(255) NOT NULL,
          `idBus` INT(11) DEFAULT NULL,
          `depart_lat` DOUBLE NOT NULL,
          `depart_lng` DOUBLE NOT NULL,
          `arrivee_lat` DOUBLE NOT NULL,
          `arrivee_lng` DOUBLE NOT NULL,
          `waypoints_json` LONGTEXT DEFAULT NULL,
          `distance_km` DECIMAL(10, 2) DEFAULT NULL,
          `cours_json` LONGTEXT DEFAULT NULL,
          `date_trajet` DATETIME DEFAULT NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`idTrajet`),
          KEY `idx_trajet_idBus` (`idBus`),
          CONSTRAINT `fk_trajet_bus` FOREIGN KEY (`idBus`) REFERENCES `bus` (`idBus`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `presence_daily` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `idEleve` INT(11) NOT NULL,
          `date_presence` DATE NOT NULL,
          `heure_montee` TIME NULL,
          `heure_descente` TIME NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY `uniq_eleve_date` (`idEleve`, `date_presence`),
          KEY `idx_presence_date` (`date_presence`),
          CONSTRAINT `fk_presence_eleve` FOREIGN KEY (`idEleve`) REFERENCES `eleve` (`idEleve`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "CREATE TABLE IF NOT EXISTS `presence_rfid` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `supabase_idrfid` BIGINT NULL,
          `codeRfid` VARCHAR(100) NOT NULL,
          `idEleve` INT NULL,
          `statut` VARCHAR(20) NULL,
          `dateactivation` DATETIME NULL,
          `synced_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          UNIQUE KEY `supabase_idrfid` (`supabase_idrfid`),
          KEY `idx_presence_rfid_eleve` (`idEleve`),
          KEY `idx_presence_rfid_code` (`codeRfid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        // Un badge reçu directement du lecteur n'a pas d'identifiant Supabase
        "ALTER TABLE `presence_rfid` MODIFY `supabase_idrfid` BIGINT NULL",

        // Temps de consultation des cours (tempsConsulteMin du rapport)
        "CREATE TABLE IF NOT EXISTS `consultation_cours` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `idEleve` INT(11) NOT NULL,
          `idCours` INT(11) NOT NULL,
          `tempsConsulteMin` DECIMAL(6,2) NOT NULL DEFAULT 0,
          `dateConsultation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          KEY `idx_consult_eleve` (`idEleve`),
          KEY `idx_consult_cours` (`idCours`),
          CONSTRAINT `fk_consult_eleve` FOREIGN KEY (`idEleve`) REFERENCES `eleve` (`idEleve`) ON DELETE CASCADE,
          CONSTRAINT `fk_consult_cours` FOREIGN KEY (`idCours`) REFERENCES `cours` (`idCours`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        "ALTER TABLE `gps` ADD INDEX `idx_gps_bus_date` (`idBus`, `dateHeure`)",

        // Les cartes déjà attribuées aux élèves doivent exister dans le stock de cartes
        "INSERT IGNORE INTO `rfid` (`codeRfid`, `statut`, `idEleve`)
         SELECT `rfidCode`, 'actif', `idEleve` FROM `eleve` WHERE `rfidCode` IS NOT NULL AND `rfidCode` <> ''",

        // Longitude erronée d'El Jem (9.0046 est à 150 km du monument)
        "UPDATE `monument_tunisie` SET `longitude` = 10.7069 WHERE `nom` LIKE '%El Jem%' AND `longitude` BETWEEN 9.0045 AND 9.0047",
        // Nom abîmé par une formule Excel lors de l'import
        "UPDATE `monument_tunisie` SET `nom` = 'Médina de Mahdia' WHERE `nom` = 'Médina +H18+B22:P2+B22:P22'",
    ];

    foreach ($migrations as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            error_log('Schema migration warning: ' . $e->getMessage());
        }
    }

    $alterColumns = [
        'quiz_assignments' => [
            'score' => 'INT DEFAULT NULL',
            'total' => 'INT DEFAULT NULL',
            'completed_at' => 'DATETIME DEFAULT NULL',
        ],
        'eleve' => [
            'rfidCode' => 'VARCHAR(100) DEFAULT NULL',
        ],
        'trajet' => [
            'statut' => "ENUM('planifie','en_cours','termine') NOT NULL DEFAULT 'planifie'",
            'heure_debut' => 'DATETIME DEFAULT NULL',
            'heure_fin' => 'DATETIME DEFAULT NULL',
        ],
    ];

    foreach ($alterColumns as $table => $columns) {
        foreach ($columns as $col => $definition) {
            try {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $definition");
            } catch (PDOException $e) {
                // column already exists
            }
        }
    }

    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS `schema_edubus_v2` (`applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
    } catch (PDOException $e) {
        error_log('Schema marker warning: ' . $e->getMessage());
    }
}
