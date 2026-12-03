-- =====================================================
-- Dichiarativi 0.22 - aggiornamento dei database creati con le versioni precedenti
-- =====================================================
-- Eseguito da "sisma aggiorna-database" (le nuove installazioni hanno già
-- le colonne in schema.sql). Idempotente.

-- Date di inizio e di cessazione del rapporto di lavoro delle Certificazioni
-- Uniche dell'archivio (punti 8 e 9), per i giorni contemporanei del rigo RC6.

ALTER TABLE `certificazione_unica` ADD COLUMN IF NOT EXISTS `inizio_rapporto` DATE NULL COMMENT 'Inizio del rapporto di lavoro (punto 8)' AFTER `conguagliata`;
ALTER TABLE `certificazione_unica` ADD COLUMN IF NOT EXISTS `cessazione_rapporto` DATE NULL COMMENT 'Cessazione del rapporto di lavoro (punto 9); NULL = in forza al 31 dicembre' AFTER `inizio_rapporto`;
