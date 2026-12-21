-- Migration 002 — compteur des échecs de connexion, côté serveur.
-- Une ligne par clé : « email:<adresse> » ou « ip:<adresse IP> ».
--   mysql -u root amaclone < migrations/002_tentatives_connexion.sql
CREATE TABLE IF NOT EXISTS tentatives_connexion (
	cle        VARCHAR(320) NOT NULL PRIMARY KEY,
	echecs     INT UNSIGNED NOT NULL DEFAULT 0,
	premier_le INT UNSIGNED NOT NULL,   -- horodatage Unix du premier échec de la fenêtre
	dernier_le INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
