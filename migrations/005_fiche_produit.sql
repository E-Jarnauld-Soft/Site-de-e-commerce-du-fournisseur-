-- ════════════════════════════════════════════════════════════════
-- Migration 005 — Fiche produit : photos supplémentaires et avis clients
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/005_fiche_produit.sql
-- Rejouable sans dégât (« IF NOT EXISTS »).
-- ════════════════════════════════════════════════════════════════
SET NAMES utf8mb4;

-- Photos en plus de l'image principale (products.product_image), affichées en vignettes.
CREATE TABLE IF NOT EXISTS product_images (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  chemin VARCHAR(200) NOT NULL,
  ordre INT NOT NULL DEFAULT 0,
  KEY idx_produit (product_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Avis clients : une note de 1 à 5, un seul avis par client et par produit.
CREATE TABLE IF NOT EXISTS avis (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  note TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
  texte TEXT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY un_avis_par_client (product_id, user_id),
  KEY idx_produit (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
