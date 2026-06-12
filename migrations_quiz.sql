-- migrations_quiz.sql
-- Add quiz generation/storage tables for EduBus

CREATE TABLE IF NOT EXISTS `quiz` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `quiz_assignments` (
  `idAssignment` INT(11) NOT NULL AUTO_INCREMENT,
  `idQuiz` INT(11) NOT NULL,
  `idEleve` INT(11) NOT NULL,
  `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('assigned','completed') NOT NULL DEFAULT 'assigned',
  PRIMARY KEY (`idAssignment`),
  UNIQUE KEY `uniq_quiz_eleve` (`idQuiz`,`idEleve`),
  KEY `idx_assignments_eleve` (`idEleve`),
  KEY `idx_assignments_quiz` (`idQuiz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Optional foreign keys (enable if your DB already uses InnoDB + consistent keys)
-- ALTER TABLE `quiz`
--   ADD CONSTRAINT `fk_quiz_cours` FOREIGN KEY (`idCours`) REFERENCES `cours`(`idCours`) ON DELETE SET NULL;
--
-- ALTER TABLE `quiz_assignments`
--   ADD CONSTRAINT `fk_quiz_assignments_quiz` FOREIGN KEY (`idQuiz`) REFERENCES `quiz`(`idQuiz`) ON DELETE CASCADE,
--   ADD CONSTRAINT `fk_quiz_assignments_eleve` FOREIGN KEY (`idEleve`) REFERENCES `eleve`(`idEleve`) ON DELETE CASCADE;
