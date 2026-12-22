-- ════════════════════════════════════════════════════════════════
-- Migration 007 — Commandes : zones de livraison, points relais, commandes et leurs lignes
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/007_commandes.sql
-- Rejouable sans dégât. Les anciennes commandes (table customer_order) sont reprises,
-- une commande par référence (tr_id) ; customer_order n'est plus écrite ensuite.
-- ════════════════════════════════════════════════════════════════
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS zones_livraison (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ville VARCHAR(60) NOT NULL,
  quartier VARCHAR(80) NOT NULL,
  frais INT NOT NULL,
  delai_jours TINYINT NOT NULL DEFAULT 1,
  active TINYINT NOT NULL DEFAULT 1,
  UNIQUE KEY un_quartier (ville, quartier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS points_relais (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ville VARCHAR(60) NOT NULL,
  nom VARCHAR(80) NOT NULL UNIQUE,
  adresse VARCHAR(160) NOT NULL,
  horaires VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commandes (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(20) NOT NULL UNIQUE,
  uid INT NOT NULL,
  statut VARCHAR(20) NOT NULL DEFAULT 'confirmee',
  nom VARCHAR(80) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  zone_id INT NULL,
  relais_id INT NULL,
  repere VARCHAR(160) NOT NULL DEFAULT '',
  mode_livraison ENUM('domicile', 'relais') NOT NULL,
  mode_paiement ENUM('livraison', 'mobile_money', 'trois_fois', 'carte') NOT NULL,
  sous_total INT NOT NULL,
  remise INT NOT NULL DEFAULT 0,
  code_promo VARCHAR(30) NULL,
  frais_livraison INT NOT NULL DEFAULT 0,
  total INT NOT NULL,
  prepaiement INT NOT NULL DEFAULT 0,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_client (uid, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commande_lignes (
  commande_id INT NOT NULL,
  product_id INT NOT NULL,
  titre VARCHAR(160) NOT NULL,
  prix_unitaire INT NOT NULL,
  quantite INT NOT NULL,
  PRIMARY KEY (commande_id, product_id),
  KEY idx_produit (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Zones de démonstration (à compléter par la boutique).
INSERT IGNORE INTO zones_livraison (ville, quartier, frais, delai_jours) VALUES
 ('Douala', 'Akwa', 1000, 1), ('Douala', 'Bonamoussadi', 1000, 1), ('Douala', 'Bonapriso', 1000, 1),
 ('Douala', 'Deïdo', 1000, 1), ('Douala', 'Kotto', 1000, 1), ('Douala', 'Makepe', 1000, 1),
 ('Douala', 'Bonabéri', 1500, 1), ('Douala', 'Logbessou', 1500, 1),
 ('Yaoundé', 'Bastos', 1500, 2), ('Yaoundé', 'Biyem-Assi', 1500, 2), ('Yaoundé', 'Essos', 1500, 2),
 ('Yaoundé', 'Mvan', 1500, 2), ('Yaoundé', 'Omnisport', 1500, 2);

INSERT IGNORE INTO points_relais (ville, nom, adresse, horaires) VALUES
 ('Douala', 'JU TECH Akwa', 'Boulevard de la Liberté, face à la poste', '10 h – 19 h, du lundi au samedi'),
 ('Yaoundé', 'JU TECH Bastos', 'Rue Joseph Mballa Eloumden, près de l''ambassade de Chine', '10 h – 19 h, du lundi au samedi');

-- Reprise des anciennes commandes : p_price y est le montant de la ligne (prix × quantité).
INSERT IGNORE INTO commandes (reference, uid, statut, nom, telephone, mode_livraison, mode_paiement, sous_total, total, cree_le)
SELECT o.tr_id, o.uid, 'confirmee',
       COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), 'Client'),
       COALESCE(u.mobile, ''), 'domicile', 'livraison', SUM(o.p_price), SUM(o.p_price), NOW()
FROM customer_order o LEFT JOIN user_info u ON u.user_id = o.uid
WHERE o.tr_id IS NOT NULL AND o.tr_id <> ''
GROUP BY o.tr_id, o.uid, u.first_name, u.last_name, u.mobile;

INSERT IGNORE INTO commande_lignes (commande_id, product_id, titre, prix_unitaire, quantite)
SELECT c.id, o.pid, LEFT(o.p_name, 160), o.p_price DIV GREATEST(o.p_qty, 1), GREATEST(o.p_qty, 1)
FROM customer_order o JOIN commandes c ON c.reference = o.tr_id COLLATE utf8mb4_unicode_ci;
