-- =====================================================
-- Oneri - spese detraibili e deducibili del contribuente
-- =====================================================
-- Richiede le tabelle dei moduli Telonio (studio), Anagrafica (soggetto,
-- documento_identita) e Deleghe (intermediario).

CREATE TABLE IF NOT EXISTS `tipo_spesa` (
  `id` INT UNSIGNED NOT NULL,
  `campo` CHAR(8) NOT NULL COMMENT 'Campo dell''importo nel modello Redditi PF (righi da RP8 a RP13: RP008002)',
  `codice` TINYINT UNSIGNED NULL COMMENT 'Codice della spesa nella colonna del codice del rigo',
  `rigo730` VARCHAR(20) NOT NULL,
  `descrizione` VARCHAR(255) NOT NULL,
  `anno_dal` SMALLINT UNSIGNED NOT NULL,
  `anno_al` SMALLINT UNSIGNED NULL,
  `tracciabile` TINYINT(1) NOT NULL COMMENT 'Detrazione o deduzione solo con pagamento tracciabile',
  `limite_rigo` DECIMAL(13,2) NULL COMMENT 'Limite per familiare o evento (un rigo ciascuno)',
  `norma` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tipo_spesa_campo` (`campo`, `codice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `file_allegato` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contenuto` LONGTEXT NOT NULL COMMENT 'File in base64',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;

CREATE TABLE IF NOT EXISTS `spesa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studio_id` INT UNSIGNED NOT NULL,
  `soggetto_id` INT UNSIGNED NOT NULL,
  `anno` SMALLINT UNSIGNED NOT NULL,
  `tipo_spesa_id` INT UNSIGNED NOT NULL,
  `familiare_id` INT UNSIGNED NULL COMMENT 'Familiare per cui la spesa è sostenuta',
  `data_pagamento` DATE NULL,
  `descrizione` VARCHAR(150) NULL COMMENT 'Fornitore o descrizione del documento',
  `codice_fiscale_fornitore` VARCHAR(16) NULL,
  `numero_documento` VARCHAR(30) NULL,
  `importo` DECIMAL(13,2) NOT NULL,
  `percentuale` DECIMAL(5,2) NOT NULL DEFAULT 100.00 COMMENT 'Quota a carico del contribuente',
  `metodo_pagamento` CHAR(1) NOT NULL DEFAULT 'T' COMMENT 'Enumerations\\MetodoPagamento',
  `esente_tracciabilita` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Medicinali, dispositivi medici, strutture pubbliche o accreditate',
  `riepilogativa` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Totale unico al posto dei documenti',
  `da_completare` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Documento caricato in blocco: dati della spesa da completare',
  `origine` CHAR(1) NOT NULL DEFAULT 'M' COMMENT 'Enumerations\\OrigineSpesa',
  `nome_file_allegato` VARCHAR(100) NULL,
  `tipo_mime_allegato` VARCHAR(50) NULL,
  `file_allegato_id` INT UNSIGNED NULL,
  `note` VARCHAR(255) NULL,
  `data_inserimento` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_spesa_soggetto` (`soggetto_id`, `anno`),
  KEY `idx_spesa_studio` (`studio_id`, `anno`),
  CONSTRAINT `fk_spesa_studio` FOREIGN KEY (`studio_id`) REFERENCES `studio` (`id`),
  CONSTRAINT `fk_spesa_soggetto` FOREIGN KEY (`soggetto_id`) REFERENCES `soggetto` (`id`),
  CONSTRAINT `fk_spesa_tipo` FOREIGN KEY (`tipo_spesa_id`) REFERENCES `tipo_spesa` (`id`),
  CONSTRAINT `fk_spesa_familiare` FOREIGN KEY (`familiare_id`) REFERENCES `soggetto` (`id`),
  CONSTRAINT `fk_spesa_file_allegato` FOREIGN KEY (`file_allegato_id`) REFERENCES `file_allegato` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `raccolta_documenti` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studio_id` INT UNSIGNED NOT NULL,
  `soggetto_id` INT UNSIGNED NOT NULL,
  `anno` SMALLINT UNSIGNED NOT NULL,
  `termine_consegna` DATE NULL,
  `data_richiesta` DATE NULL,
  `note` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_raccolta_documenti` (`soggetto_id`, `anno`),
  KEY `idx_raccolta_documenti_studio` (`studio_id`, `termine_consegna`),
  CONSTRAINT `fk_raccolta_documenti_studio` FOREIGN KEY (`studio_id`) REFERENCES `studio` (`id`),
  CONSTRAINT `fk_raccolta_documenti_soggetto` FOREIGN KEY (`soggetto_id`) REFERENCES `soggetto` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `documento_richiesto` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `raccolta_documenti_id` INT UNSIGNED NOT NULL,
  `descrizione` VARCHAR(150) NOT NULL,
  `tipo_spesa_id` INT UNSIGNED NULL,
  `familiare_id` INT UNSIGNED NULL,
  `stato` CHAR(1) NOT NULL DEFAULT 'D' COMMENT 'Enumerations\\StatoDocumento',
  `data_consegna` DATE NULL,
  PRIMARY KEY (`id`),
  KEY `idx_documento_richiesto_raccolta` (`raccolta_documenti_id`),
  CONSTRAINT `fk_documento_richiesto_raccolta` FOREIGN KEY (`raccolta_documenti_id`) REFERENCES `raccolta_documenti` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_documento_richiesto_tipo` FOREIGN KEY (`tipo_spesa_id`) REFERENCES `tipo_spesa` (`id`),
  CONSTRAINT `fk_documento_richiesto_familiare` FOREIGN KEY (`familiare_id`) REFERENCES `soggetto` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `delega_precompilata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studio_id` INT UNSIGNED NOT NULL,
  `soggetto_id` INT UNSIGNED NOT NULL,
  `numero` VARCHAR(16) NOT NULL,
  `data_conferimento` DATE NOT NULL,
  `tipo_firma` CHAR(1) NOT NULL COMMENT 'Enumerations\\TipoFirmaDelega',
  `documento_identita_id` INT UNSIGNED NULL,
  `nome_file` VARCHAR(100) NULL,
  `file_allegato_id` INT UNSIGNED NULL,
  `impronta` CHAR(64) NULL COMMENT 'SHA-256 del PDF della delega',
  `note` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_delega_precompilata_soggetto` (`soggetto_id`, `data_conferimento`),
  CONSTRAINT `fk_delega_precompilata_studio` FOREIGN KEY (`studio_id`) REFERENCES `studio` (`id`),
  CONSTRAINT `fk_delega_precompilata_soggetto` FOREIGN KEY (`soggetto_id`) REFERENCES `soggetto` (`id`),
  CONSTRAINT `fk_delega_precompilata_documento` FOREIGN KEY (`documento_identita_id`) REFERENCES `documento_identita` (`id`),
  CONSTRAINT `fk_delega_precompilata_file_allegato` FOREIGN KEY (`file_allegato_id`) REFERENCES `file_allegato` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `richiesta_precompilata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studio_id` INT UNSIGNED NOT NULL,
  `anno` SMALLINT UNSIGNED NOT NULL COMMENT 'Anno d''imposta',
  `modello` CHAR(3) NOT NULL COMMENT 'Enumerations\\ModelloPrecompilata',
  `tipo_richiedente` CHAR(1) NOT NULL COMMENT 'Enumerations\\TipoRichiedente',
  `richiedente_id` INT UNSIGNED NOT NULL,
  `fornitore_id` INT UNSIGNED NULL COMMENT 'Intermediario che trasmette, se diverso dal richiedente',
  `cellulare` VARCHAR(12) NULL,
  `email` VARCHAR(50) NULL,
  `stato` CHAR(1) NOT NULL DEFAULT 'B' COMMENT 'Enumerations\\StatoRichiesta',
  `data_invio` DATE NULL,
  `protocollo` VARCHAR(30) NULL,
  `data_inserimento` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_richiesta_precompilata_studio` (`studio_id`, `anno`),
  CONSTRAINT `fk_richiesta_precompilata_studio` FOREIGN KEY (`studio_id`) REFERENCES `studio` (`id`),
  CONSTRAINT `fk_richiesta_precompilata_richiedente` FOREIGN KEY (`richiedente_id`) REFERENCES `intermediario` (`id`),
  CONSTRAINT `fk_richiesta_precompilata_fornitore` FOREIGN KEY (`fornitore_id`) REFERENCES `intermediario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contribuente_richiesta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `richiesta_precompilata_id` INT UNSIGNED NOT NULL,
  `soggetto_id` INT UNSIGNED NOT NULL,
  `delega_precompilata_id` INT UNSIGNED NOT NULL,
  `reddito_complessivo` INT NULL COMMENT 'Della dichiarazione dell''anno precedente',
  `rigo_differenza` INT NULL,
  `assenza_dichiarazione` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contribuente_richiesta` (`richiesta_precompilata_id`, `soggetto_id`),
  CONSTRAINT `fk_contribuente_richiesta_richiesta` FOREIGN KEY (`richiesta_precompilata_id`) REFERENCES `richiesta_precompilata` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contribuente_richiesta_soggetto` FOREIGN KEY (`soggetto_id`) REFERENCES `soggetto` (`id`),
  CONSTRAINT `fk_contribuente_richiesta_delega` FOREIGN KEY (`delega_precompilata_id`) REFERENCES `delega_precompilata` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `precompilata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `studio_id` INT UNSIGNED NOT NULL,
  `soggetto_id` INT UNSIGNED NOT NULL,
  `anno` SMALLINT UNSIGNED NOT NULL,
  `nome_file` VARCHAR(100) NOT NULL,
  `data_importazione` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_precompilata` (`soggetto_id`, `anno`),
  CONSTRAINT `fk_precompilata_studio` FOREIGN KEY (`studio_id`) REFERENCES `studio` (`id`),
  CONSTRAINT `fk_precompilata_soggetto` FOREIGN KEY (`soggetto_id`) REFERENCES `soggetto` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `voce_precompilata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `precompilata_id` INT UNSIGNED NOT NULL,
  `tipo_spesa_id` INT UNSIGNED NOT NULL,
  `importo` DECIMAL(13,2) NOT NULL,
  `codice_fiscale` VARCHAR(16) NULL COMMENT 'Codice fiscale del coniuge (E22)',
  PRIMARY KEY (`id`),
  KEY `idx_voce_precompilata` (`precompilata_id`),
  CONSTRAINT `fk_voce_precompilata_precompilata` FOREIGN KEY (`precompilata_id`) REFERENCES `precompilata` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_voce_precompilata_tipo` FOREIGN KEY (`tipo_spesa_id`) REFERENCES `tipo_spesa` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
