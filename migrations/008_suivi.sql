-- ════════════════════════════════════════════════════════════════
-- Migration 008 — Suivi des commandes (étapes datées) et compte administrateur
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/008_suivi.sql
-- Rejouable sans dégât.
-- Pour donner l'accès à l'administration à un compte existant (à faire à la main) :
--   UPDATE user_info SET est_admin = 1 WHERE email = 'adresse@du.compte';
-- ════════════════════════════════════════════════════════════════
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS commande_etapes (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  statut VARCHAR(20) NOT NULL,
  note VARCHAR(160) NOT NULL DEFAULT '',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_commande (commande_id, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE user_info ADD COLUMN IF NOT EXISTS est_admin TINYINT NOT NULL DEFAULT 0;

-- Les commandes déjà passées reçoivent leur première étape (celle de leur statut actuel).
INSERT INTO commande_etapes (commande_id, statut, cree_le)
SELECT c.id, c.statut, c.cree_le FROM commandes c
WHERE NOT EXISTS (SELECT 1 FROM commande_etapes e WHERE e.commande_id = c.id);
