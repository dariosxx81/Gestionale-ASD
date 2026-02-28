-- ============================================================
-- GESTIONALE ASD ETNABIKELAND - Schema Database
-- Versione 1.0 | Febbraio 2026
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+01:00";
SET NAMES 'utf8mb4';


-- ------------------------------------------------------------
-- TABELLA: utenti (autenticazione)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `utenti` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nome` VARCHAR(100),
  `email` VARCHAR(150),
  `ruolo` ENUM('admin','operatore','visualizzatore') DEFAULT 'operatore',
  `attivo` TINYINT(1) DEFAULT 1,
  `ultimo_accesso` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Utente admin di default (password: admin123 - cambiare al primo accesso!)
INSERT INTO `utenti` (`username`, `password`, `nome`, `ruolo`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Amministratore', 'admin');

-- ------------------------------------------------------------
-- TABELLA: anni_fiscali
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `anni_fiscali` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `anno` YEAR NOT NULL UNIQUE,
  `saldo_iniziale_cassa` DECIMAL(10,2) DEFAULT 0.00,
  `saldo_iniziale_banca` DECIMAL(10,2) DEFAULT 0.00,
  `saldo_iniziale_paypal` DECIMAL(10,2) DEFAULT 0.00,
  `saldo_iniziale_qss` DECIMAL(10,2) DEFAULT 0.00,
  `saldo_iniziale_scuola` DECIMAL(10,2) DEFAULT 0.00,
  `saldo_iniziale_crediti` DECIMAL(10,2) DEFAULT 0.00,
  `chiuso` TINYINT(1) DEFAULT 0,
  `note` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dati reali da file Excel
INSERT INTO `anni_fiscali` (`anno`, `saldo_iniziale_cassa`, `saldo_iniziale_banca`, `saldo_iniziale_paypal`, `saldo_iniziale_qss`, `saldo_iniziale_scuola`, `saldo_iniziale_crediti`, `chiuso`) VALUES
('2025', 0.00, 0.00, 374.98, 246.00, 3455.00, 927.05, 1),
('2026', 470.36, 930.00, 399.98, 1196.00, 3334.51, 571.47, 0);

-- ------------------------------------------------------------
-- TABELLA: soci
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `soci` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nome` VARCHAR(100) NOT NULL,
  `cognome` VARCHAR(100),
  `nome_completo` VARCHAR(200) GENERATED ALWAYS AS (CONCAT(IFNULL(`cognome`,''), IF(`cognome` IS NOT NULL AND `cognome` != '', ' ', ''), `nome`)) STORED,
  `email` VARCHAR(150),
  `telefono` VARCHAR(20),
  `data_nascita` DATE NULL,
  `codice_fiscale` VARCHAR(16),
  `indirizzo` TEXT,
  `citta` VARCHAR(100),
  `cap` VARCHAR(5),
  `numero_tessera_fci` VARCHAR(50),
  `categoria_agonistica` VARCHAR(100),
  `note` TEXT,
  `attivo` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_nome` (`nome`, `cognome`),
  INDEX `idx_attivo` (`attivo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABELLA: categorie_movimento
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorie_movimento` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nome` VARCHAR(100) NOT NULL,
  `tipo` ENUM('entrata','uscita','neutro') NOT NULL DEFAULT 'entrata',
  `conto_default` ENUM('cassa','banca','paypal','qss','scuola','tutti') DEFAULT 'banca',
  `colore` VARCHAR(7) DEFAULT '#28a745',
  `icona` VARCHAR(50) DEFAULT 'bi-cash',
  `ordinamento` INT DEFAULT 0,
  `attiva` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categorie predefinite da analisi file Excel
INSERT INTO `categorie_movimento` (`nome`, `tipo`, `conto_default`, `colore`, `icona`, `ordinamento`) VALUES
('Quota sociale scuola',       'entrata', 'banca',   '#28a745', 'bi-people-fill',       1),
('Tesseramento',               'entrata', 'banca',   '#20c997', 'bi-card-checklist',    2),
('Attività sportiva',          'entrata', 'banca',   '#0d6efd', 'bi-bicycle',           3),
('Erogazione liberale',        'entrata', 'banca',   '#6f42c1', 'bi-heart-fill',        4),
('Contributo FCI',             'entrata', 'banca',   '#fd7e14', 'bi-trophy-fill',       5),
('Abbigliamento sportivo',     'entrata', 'banca',   '#17a2b8', 'bi-shop',              6),
('Altre entrate',              'entrata', 'banca',   '#6c757d', 'bi-plus-circle',       7),
('Rimanenza anno precedente',  'entrata', 'tutti',   '#adb5bd', 'bi-arrow-return-right',8),
('Commissioni banca',          'uscita',  'banca',   '#dc3545', 'bi-bank',              10),
('Pagamento POS',              'uscita',  'banca',   '#dc3545', 'bi-credit-card',       11),
('Gasolio / Carburante',       'uscita',  'cassa',   '#fd7e14', 'bi-fuel-pump-fill',    12),
('Materiali / Bricoman',       'uscita',  'banca',   '#6c757d', 'bi-tools',             13),
('Affitto / Pagamento sede',   'uscita',  'banca',   '#dc3545', 'bi-house-fill',        14),
('Assicurazioni',              'uscita',  'banca',   '#ffc107', 'bi-shield-check',      15),
('Affiliazioni / Gare FCI',    'uscita',  'banca',   '#e83e8c', 'bi-flag-fill',         16),
('Rimborso spese',             'uscita',  'cassa',   '#fd7e14', 'bi-arrow-return-left', 17),
('Versamento in banca',        'neutro',  'cassa',   '#6c757d', 'bi-bank2',             18),
('Prelievo da banca',          'neutro',  'banca',   '#6c757d', 'bi-cash-stack',        19),
('Altre uscite',               'uscita',  'banca',   '#dc3545', 'bi-dash-circle',       20);

-- ------------------------------------------------------------
-- TABELLA: movimenti (Libro Cassa)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `movimenti` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `anno_fiscale_id` INT NOT NULL,
  `data_movimento` DATE NOT NULL,
  `intestazione` VARCHAR(250) NOT NULL,
  `socio_id` INT NULL,
  `categoria_id` INT NOT NULL,
  `riferimento` VARCHAR(100) NULL COMMENT 'es. qss, banca, scuola',
  `numero_ricevuta` INT NULL,
  `ambito` VARCHAR(50) NULL COMMENT 'scuola, rimborso, uscite, ecc.',
  -- Conti
  `importo_cassa` DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Cassa fisica / contanti',
  `importo_qss` DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Quota sociale scuola',
  `importo_banca_entrata` DECIMAL(10,2) DEFAULT 0.00,
  `importo_banca_uscita` DECIMAL(10,2) DEFAULT 0.00,
  `importo_paypal_entrata` DECIMAL(10,2) DEFAULT 0.00,
  `importo_paypal_uscita` DECIMAL(10,2) DEFAULT 0.00,
  `importo_credito` DECIMAL(10,2) DEFAULT 0.00,
  `importo_extra` DECIMAL(10,2) DEFAULT 0.00,
  -- Metadati
  `note` TEXT NULL,
  `stato` ENUM('confermato','in_attesa','annullato') DEFAULT 'confermato',
  `riconciliato` TINYINT(1) DEFAULT 0 COMMENT '1 se abbinato a mov. bancario',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`anno_fiscale_id`) REFERENCES `anni_fiscali`(`id`),
  FOREIGN KEY (`socio_id`) REFERENCES `soci`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`categoria_id`) REFERENCES `categorie_movimento`(`id`),
  INDEX `idx_data` (`data_movimento`),
  INDEX `idx_anno` (`anno_fiscale_id`),
  INDEX `idx_socio` (`socio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABELLA: movimenti_bancari (Estratto Conto)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `movimenti_bancari` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `anno_fiscale_id` INT NOT NULL,
  `data_contabile` DATE NOT NULL,
  `data_valuta` DATE NULL,
  `tipo_operazione` VARCHAR(100) NULL COMMENT 'GIROCONTO/BONIFICO, POS, COMMISSIONI',
  `descrizione` TEXT NOT NULL,
  `importo` DECIMAL(10,2) NOT NULL COMMENT 'Positivo=entrata, Negativo=uscita',
  `saldo_progressivo` DECIMAL(10,2) NULL,
  `movimento_id` INT NULL COMMENT 'FK -> movimenti (riconciliazione)',
  `riconciliato` TINYINT(1) DEFAULT 0,
  `note` TEXT NULL,
  `hash_univoco` VARCHAR(64) NULL COMMENT 'MD5 per evitare duplicati import',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`anno_fiscale_id`) REFERENCES `anni_fiscali`(`id`),
  FOREIGN KEY (`movimento_id`) REFERENCES `movimenti`(`id`) ON DELETE SET NULL,
  INDEX `idx_data_contabile` (`data_contabile`),
  UNIQUE KEY `uk_hash` (`hash_univoco`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABELLA: ricevute
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ricevute` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `numero` INT NOT NULL,
  `anno_fiscale_id` INT NOT NULL,
  `socio_id` INT NOT NULL,
  `movimento_id` INT NOT NULL,
  `data_emissione` DATE NOT NULL,
  `importo` DECIMAL(10,2) NOT NULL,
  `tipo` VARCHAR(100) NULL,
  `stampata` TINYINT(1) DEFAULT 0,
  UNIQUE KEY `uk_ricevuta_anno` (`numero`, `anno_fiscale_id`),
  FOREIGN KEY (`socio_id`) REFERENCES `soci`(`id`),
  FOREIGN KEY (`movimento_id`) REFERENCES `movimenti`(`id`),
  FOREIGN KEY (`anno_fiscale_id`) REFERENCES `anni_fiscali`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- VISTA: v_saldi_correnti (per Dashboard)
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW `v_saldi_correnti` AS
SELECT
  af.anno,
  af.saldo_iniziale_cassa  + COALESCE(SUM(m.importo_cassa), 0)                                           AS saldo_cassa,
  af.saldo_iniziale_banca  + COALESCE(SUM(m.importo_banca_entrata - m.importo_banca_uscita), 0)          AS saldo_banca,
  af.saldo_iniziale_paypal + COALESCE(SUM(m.importo_paypal_entrata - m.importo_paypal_uscita), 0)        AS saldo_paypal,
  af.saldo_iniziale_qss    + COALESCE(SUM(m.importo_qss), 0)                                             AS saldo_qss,
  af.saldo_iniziale_crediti + COALESCE(SUM(m.importo_credito), 0)                                        AS saldo_crediti,
  COALESCE(SUM(m.importo_banca_entrata + m.importo_paypal_entrata + m.importo_qss + GREATEST(m.importo_cassa,0)), 0) AS totale_entrate,
  COALESCE(SUM(m.importo_banca_uscita + m.importo_paypal_uscita + ABS(LEAST(m.importo_cassa,0))), 0)    AS totale_uscite
FROM `anni_fiscali` af
LEFT JOIN `movimenti` m ON m.anno_fiscale_id = af.id AND m.stato != 'annullato'
GROUP BY af.id;
