-- =====================================================
-- Telonio 0.11 - aggiornamento dei database creati con le versioni precedenti
-- =====================================================
-- Eseguito da "sisma aggiorna-database" (le nuove installazioni hanno già la
-- colonna in schema.sql). Idempotente.
--
-- Blocco della sessione per inattività: minuti di inattività scelti
-- dall'utente nel profilo (0: solo a mano), 15 per gli utenti esistenti.

ALTER TABLE `utente`
  ADD COLUMN IF NOT EXISTS `blocco_inattivita` TINYINT UNSIGNED NOT NULL DEFAULT 15
  COMMENT 'Minuti di inattività prima del blocco della sessione, 0 solo a mano'
  AFTER `ultimo_accesso`;
