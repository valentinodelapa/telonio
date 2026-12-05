-- =====================================================
-- Dichiarativi 0.26 - aggiornamento dei database creati con le versioni precedenti
-- =====================================================
-- Eseguito da "sisma aggiorna-database" (le nuove installazioni hanno già
-- le colonne in schema.sql). Idempotente.

-- Modello 730 integrativo e rettificativo e comunicazione dei dati
-- rettificati del CAF o del professionista (73C): 730 originario, codici
-- delle caselle "730 integrativo" e "730 rettificativo"; assistenza
-- fiscale prestata da un CAF (numero di iscrizione all'albo, società di
-- servizi, sede periferica) o da un'associazione professionale.

ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `dichiarazione_originale_id` INT UNSIGNED NULL COMMENT 'Modello 730 integrativo, rettificativo o comunicazione dei dati rettificati: 730 originario' AFTER `data_consegna`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `codice_integrativo` TINYINT UNSIGNED NULL COMMENT 'Modello 730: casella "730 integrativo" (1 imposte, 2 sostituto, 3 entrambi)' AFTER `dichiarazione_originale_id`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `codice_rettificativo` TINYINT UNSIGNED NULL COMMENT 'Modello 730: casella "730 rettificativo" (1 errori, 2 visto infedele, 3 entrambi)' AFTER `codice_integrativo`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `comunicazione_rettificati` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Modello 730: comunicazione dei dati rettificati del CAF o del professionista (73C)' AFTER `codice_rettificativo`;
ALTER TABLE `dichiarazione` DROP FOREIGN KEY IF EXISTS `fk_dichiarazione_originale`;
ALTER TABLE `dichiarazione` ADD CONSTRAINT `fk_dichiarazione_originale` FOREIGN KEY (`dichiarazione_originale_id`) REFERENCES `dichiarazione` (`id`);
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `associazione_professionale_id` INT UNSIGNED NULL COMMENT 'Modello 730: associazione professionale che presta l''assistenza fiscale (con il professionista del visto)' AFTER `comunicazione_rettificati`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `numero_albo_caf` VARCHAR(5) NULL COMMENT 'Modello 730: numero di iscrizione all''albo del CAF che presta l''assistenza fiscale' AFTER `associazione_professionale_id`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `societa_servizi_caf` VARCHAR(11) NULL COMMENT 'Modello 730: codice fiscale della società di servizi del CAF' AFTER `numero_albo_caf`;
ALTER TABLE `dichiarazione` ADD COLUMN IF NOT EXISTS `sede_periferica_caf` VARCHAR(5) NULL COMMENT 'Modello 730: progressivo della sede periferica del CAF o della società di servizi' AFTER `societa_servizi_caf`;
ALTER TABLE `dichiarazione` DROP FOREIGN KEY IF EXISTS `fk_dichiarazione_associazione`;
ALTER TABLE `dichiarazione` ADD CONSTRAINT `fk_dichiarazione_associazione` FOREIGN KEY (`associazione_professionale_id`) REFERENCES `soggetto` (`id`);
