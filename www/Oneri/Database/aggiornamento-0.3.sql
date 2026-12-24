-- =====================================================
-- Oneri 0.3 - aggiornamento dei database creati con le versioni precedenti
-- =====================================================
-- Eseguito da "sisma aggiorna-database" (le nuove installazioni hanno già la
-- colonna in schema.sql). Idempotente.
--
-- Caricamento dei documenti in blocco: le spese create dai file caricati
-- restano da completare finché lo studio non ne indica i dati.

ALTER TABLE `spesa`
  ADD COLUMN IF NOT EXISTS `da_completare` TINYINT(1) NOT NULL DEFAULT 0
  COMMENT 'Documento caricato in blocco: dati della spesa da completare'
  AFTER `riepilogativa`;
