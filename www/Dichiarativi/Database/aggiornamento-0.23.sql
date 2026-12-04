-- =====================================================
-- Dichiarativi 0.23 - aggiornamento dei database creati con le versioni precedenti
-- =====================================================
-- Eseguito da "sisma aggiorna-database" (le nuove installazioni hanno già
-- le colonne in schema.sql). Idempotente.

-- Modello 730: sostituto d'imposta che effettua il conguaglio, 730 dei
-- dipendenti senza sostituto, dichiarazione congiunta (730 del coniuge),
-- data di consegna del 730 a chi presta l'assistenza fiscale.

ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `sostituto_id` INT UNSIGNED NULL COMMENT 'Modello 730: sostituto d''imposta che effettua il conguaglio' AFTER `due_per_mille`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `senza_sostituto` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Modello 730: dipendenti senza sostituto (saldo con F24, rimborso dall''Agenzia)' AFTER `sostituto_id`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `dichiarazione_coniuge_id` INT UNSIGNED NULL COMMENT 'Modello 730: 730 del coniuge nella dichiarazione congiunta (sulla dichiarazione del dichiarante)' AFTER `senza_sostituto`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `data_consegna` DATE NULL COMMENT 'Modello 730: consegna del 730 a chi presta l''assistenza fiscale' AFTER `dichiarazione_coniuge_id`;
ALTER TABLE `dichiarazione` DROP FOREIGN KEY IF EXISTS `fk_dichiarazione_sostituto`;
ALTER TABLE `dichiarazione` ADD CONSTRAINT `fk_dichiarazione_sostituto` FOREIGN KEY (`sostituto_id`) REFERENCES `soggetto` (`id`);
ALTER TABLE `dichiarazione` DROP FOREIGN KEY IF EXISTS `fk_dichiarazione_coniuge`;
ALTER TABLE `dichiarazione` ADD CONSTRAINT `fk_dichiarazione_coniuge` FOREIGN KEY (`dichiarazione_coniuge_id`) REFERENCES `dichiarazione` (`id`) ON DELETE SET NULL;
