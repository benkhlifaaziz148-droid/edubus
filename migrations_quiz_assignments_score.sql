-- Add score tracking columns to quiz_assignments
ALTER TABLE `quiz_assignments`
  ADD COLUMN IF NOT EXISTS `score` INT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `total` INT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `completed_at` DATETIME DEFAULT NULL;
