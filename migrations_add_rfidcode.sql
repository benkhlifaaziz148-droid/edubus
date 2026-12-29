-- Add rfidCode column to eleve table
ALTER TABLE `eleve` ADD COLUMN `rfidCode` VARCHAR(100) DEFAULT NULL AFTER `idBus`;
