-- ════════════════════════════════════════════════════════════════
-- Migration 010 — Commandes reprises de l'ancien site : leur stock n'a jamais été prélevé
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/010_stock_preleve.sql
-- Rejouable. Sans ce marqueur, annuler une ancienne commande ajouterait du stock fictif.
-- ════════════════════════════════════════════════════════════════
ALTER TABLE commandes ADD COLUMN IF NOT EXISTS stock_preleve TINYINT NOT NULL DEFAULT 1;
UPDATE commandes SET stock_preleve = 0 WHERE reference NOT LIKE 'VLT-%' AND reference NOT LIKE 'JUT-%';
