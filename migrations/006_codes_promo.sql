-- ════════════════════════════════════════════════════════════════
-- Migration 006 — Codes promo du panier
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/006_codes_promo.sql
-- Rejouable sans dégât (« IF NOT EXISTS », « INSERT IGNORE »).
-- type 'pourcent' : valeur = pourcentage ; 'montant' : valeur = FCFA retirés.
-- minimum : sous-total exigé ; debut / fin : période de validité (NULL = sans limite).
-- ════════════════════════════════════════════════════════════════
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS codes_promo (
  code VARCHAR(30) NOT NULL PRIMARY KEY,
  type ENUM('pourcent', 'montant') NOT NULL,
  valeur INT NOT NULL CHECK (valeur > 0),
  minimum INT NOT NULL DEFAULT 0,
  debut DATETIME NULL,
  fin DATETIME NULL,
  actif TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Codes de démonstration (à remplacer par les vrais codes de la boutique).
INSERT IGNORE INTO codes_promo (code, type, valeur, minimum, debut, fin, actif) VALUES
 ('BIENVENUE10', 'pourcent', 10, 0, NULL, NULL, 1),
 ('VOLTA5000', 'montant', 5000, 50000, NULL, NULL, 1),
 ('NOEL2025', 'pourcent', 15, 0, '2025-12-01', '2025-12-31 23:59:59', 1);
