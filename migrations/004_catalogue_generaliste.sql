-- ════════════════════════════════════════════════════════════════
-- Migration 004 — Volta devient une boutique généraliste
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/004_catalogue_generaliste.sql
-- Rejouable sans dégât : colonnes « IF NOT EXISTS », lignes « INSERT IGNORE ».
-- - Rayons (catégories sans parent) et sous-rayons (parent_id).
--   Les catégories 1 à 8 gardent leur numéro : paniers et commandes restent valides.
-- - Produits : ancien prix (remise), stock, date d'ajout, fin de Super deal.
-- - Caractéristiques des produits (pour les filtres : Mémoire, SIM…).
-- - Un catalogue de démonstration pour les nouveaux rayons.
-- ════════════════════════════════════════════════════════════════
SET NAMES utf8mb4;

-- 1) Schéma ────────────────────────────────────────────────────────
ALTER TABLE categories
  ADD COLUMN IF NOT EXISTS parent_id INT NULL,
  ADD COLUMN IF NOT EXISTS slug VARCHAR(80) NULL,
  ADD COLUMN IF NOT EXISTS icone VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS ordre INT NOT NULL DEFAULT 0;

ALTER TABLE products
  MODIFY product_title VARCHAR(160) NOT NULL,
  ADD COLUMN IF NOT EXISTS product_old_price INT NULL,
  ADD COLUMN IF NOT EXISTS product_stock INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS product_created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS product_deal_fin DATETIME NULL;

CREATE TABLE IF NOT EXISTS product_attributes (
  product_id INT NOT NULL,
  nom VARCHAR(40) NOT NULL,
  valeur VARCHAR(80) NOT NULL,
  PRIMARY KEY (product_id, nom, valeur),
  KEY idx_nom_valeur (nom, valeur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Rayons (numéros 100 et plus) ─────────────────────────────────
INSERT IGNORE INTO categories (cat_id, cat_title, parent_id, slug, icone, ordre) VALUES
 (101, 'Téléphones & tablettes', NULL, 'telephones-tablettes', 'illustrations/iphone-13.svg', 1),
 (102, 'Électronique',           NULL, 'electronique',         'illustrations/tv-43-crystal.svg', 2),
 (103, 'Électroménager',         NULL, 'electromenager',       'illustrations/refrigerateur.svg', 3),
 (104, 'Informatique',           NULL, 'informatique',         'illustrations/hp-250-g9.svg', 4),
 (105, 'Maison & bureau',        NULL, 'maison-bureau',        'illustrations/canape.svg', 5),
 (106, 'Beauté & santé',         NULL, 'beaute-sante',         'illustrations/parfum.svg', 6),
 (107, 'Mode',                   NULL, 'mode',                 'illustrations/basket.svg', 7),
 (108, 'Jeux & jouets',          NULL, 'jeux-jouets',          'illustrations/dualsense.svg', 8);

-- 3) Les 8 catégories d'origine deviennent des sous-rayons ──────────
UPDATE categories SET parent_id = 101, slug = 'smartphones',        icone = 'illustrations/iphone-13.svg',      ordre = 1 WHERE cat_id = 1;
UPDATE categories SET parent_id = 104, slug = 'ordinateurs',        icone = 'illustrations/hp-250-g9.svg',      ordre = 1 WHERE cat_id = 2;
UPDATE categories SET parent_id = 101, slug = 'tablettes',          icone = 'illustrations/galaxy-tab-a9.svg',  ordre = 2 WHERE cat_id = 3;
UPDATE categories SET parent_id = 102, slug = 'audio',              icone = 'illustrations/flip-6.svg',         ordre = 2 WHERE cat_id = 4;
UPDATE categories SET parent_id = 101, slug = 'montres-connectees', icone = 'illustrations/galaxy-watch6.svg',  ordre = 3 WHERE cat_id = 5;
UPDATE categories SET parent_id = 102, slug = 'tv-image',           icone = 'illustrations/tv-43-crystal.svg',  ordre = 1 WHERE cat_id = 6;
UPDATE categories SET parent_id = 108, slug = 'gaming',             icone = 'illustrations/dualsense.svg',      ordre = 1 WHERE cat_id = 7;
UPDATE categories SET parent_id = 104, slug = 'accessoires',        icone = 'illustrations/powercore.svg',      ordre = 2 WHERE cat_id = 8;

-- 4) Nouveaux sous-rayons (numéros 200 et plus) ───────────────────
INSERT IGNORE INTO categories (cat_id, cat_title, parent_id, slug, icone, ordre) VALUES
 (201, 'Réfrigérateurs',       103, 'refrigerateurs',       'illustrations/refrigerateur.svg', 1),
 (202, 'Cuisson',              103, 'cuisson',              'illustrations/micro-ondes.svg', 2),
 (203, 'Lavage',               103, 'lavage',               'illustrations/machine-a-laver.svg', 3),
 (204, 'Petit électroménager', 103, 'petit-electromenager', 'illustrations/mixeur.svg', 4),
 (205, 'Ventilation',          103, 'ventilation',          'illustrations/ventilateur.svg', 5),
 (206, 'Salon',                105, 'salon',                'illustrations/canape.svg', 1),
 (207, 'Bureau',               105, 'bureau',               'illustrations/chaise-bureau.svg', 2),
 (208, 'Parfums',              106, 'parfums',              'illustrations/parfum.svg', 1),
 (209, 'Soins du corps',       106, 'soins-du-corps',       'illustrations/creme.svg', 2),
 (210, 'Chaussures',           107, 'chaussures',           'illustrations/basket.svg', 1),
 (211, 'Sacs',                 107, 'sacs',                 'illustrations/sac.svg', 2);

-- Chaque catégorie a désormais une adresse : le slug devient obligatoire et unique.
ALTER TABLE categories MODIFY slug VARCHAR(80) NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_categories_slug ON categories (slug);

-- 5) Marques des nouveaux rayons ──────────────────────────────────
INSERT IGNORE INTO brands (brand_id, brand_title) VALUES
 (13, 'Hisense'), (14, 'Midea'), (15, 'Binatone'), (16, 'Générique');

-- 6) Catalogue de démonstration (ids 29 à 40, prix de la maquette validée) ─
INSERT IGNORE INTO products (product_id, product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_condition) VALUES
 (29, 201, 13, 'Réfrigérateur combiné 245 L – No Frost, classe A+', 285000, 329000, 'Réfrigérateur combiné 245 litres, froid ventilé No Frost, classe énergétique A+.', 'illustrations/refrigerateur.svg', 'réfrigérateur refrigerateur frigo congélateur froid électroménager', 'neuf'),
 (30, 203, 4,  'Machine à laver 7 kg – 15 programmes, hublot',      215000, 249000, 'Lave-linge à hublot 7 kg, 15 programmes, essorage 1200 tours.', 'illustrations/machine-a-laver.svg', 'machine à laver lave-linge linge lessive électroménager', 'neuf'),
 (31, 202, 14, 'Micro-ondes 20 L – 700 W, minuterie digitale',        58000,  69000, 'Four micro-ondes 20 litres, 700 W, 5 niveaux de puissance.', 'illustrations/micro-ondes.svg', 'micro-ondes micro onde four cuisine électroménager', 'neuf'),
 (32, 204, 15, 'Blender 1,5 L – 2 vitesses, lames inox',              18500,  24000, 'Blender 1,5 litre, 2 vitesses et fonction impulsion, lames en inox.', 'illustrations/mixeur.svg', 'blender mixeur jus cuisine électroménager', 'neuf'),
 (33, 205, 15, 'Ventilateur sur pied 16" – 3 vitesses, oscillant',    22000,   NULL, 'Ventilateur sur pied 16 pouces, 3 vitesses, oscillation automatique.', 'illustrations/ventilateur.svg', 'ventilateur ventilo air frais chaleur', 'neuf'),
 (34, 202, 14, 'Cuisinière 4 feux gaz avec four – 60 cm',            165000, 189000, 'Cuisinière à gaz 4 feux avec four, largeur 60 cm, allumage électrique.', 'illustrations/cuisiniere.svg', 'cuisinière cuisiniere gaz four feux cuisine électroménager', 'neuf'),
 (35, 210, 16, 'Baskets homme – semelle légère, pointures 40 à 45',   25000,  32000, 'Baskets homme en toile respirante, semelle légère. Pointures 40 à 45.', 'illustrations/basket.svg', 'baskets chaussures sneakers homme mode', 'neuf'),
 (36, 211, 16, 'Sac à main femme – similicuir, grand format',         18000,   NULL, 'Sac à main grand format en similicuir, fermeture zippée.', 'illustrations/sac.svg', 'sac à main sac femme maroquinerie mode', 'neuf'),
 (37, 208, 16, 'Eau de parfum homme 100 ml – notes boisées',          32000,  38000, 'Eau de parfum pour homme, 100 ml, notes boisées et épicées.', 'illustrations/parfum.svg', 'parfum eau de parfum homme beauté', 'neuf'),
 (38, 209, 16, 'Crème hydratante corps 400 ml – karité',               8500,   NULL, 'Crème hydratante pour le corps au beurre de karité, 400 ml.', 'illustrations/creme.svg', 'crème creme hydratante karité corps beauté soin', 'neuf'),
 (39, 206, 16, 'Canapé 3 places – tissu bleu, pieds bois',           320000, 365000, 'Canapé 3 places en tissu bleu, pieds en bois massif.', 'illustrations/canape.svg', 'canapé canape salon sofa meuble maison', 'neuf'),
 (40, 207, 16, 'Chaise de bureau ergonomique – accoudoirs, roulettes', 55000, 65000, 'Chaise de bureau ergonomique, hauteur réglable, accoudoirs, 5 roulettes.', 'illustrations/chaise-bureau.svg', 'chaise de bureau fauteuil bureau siège meuble', 'neuf');

-- 7) Stock : 10 pièces partout, sauf l'Aqua 2 épuisé (pour le filtre « En stock »).
--    Seuls les stocks jamais renseignés (0 par défaut) sont fixés : rejouer ne les écrase pas.
UPDATE products SET product_stock = 10 WHERE product_stock = 0 AND product_id <> 3;

-- 8) Caractéristiques des smartphones (filtres Mémoire et SIM) ─────
INSERT IGNORE INTO product_attributes (product_id, nom, valeur) VALUES
 (1, 'Mémoire', '64 Go'), (2, 'Mémoire', '64 Go'), (3, 'Mémoire', '64 Go'),
 (4, 'Mémoire', '128 Go'), (5, 'Mémoire', '128 Go'), (6, 'Mémoire', '128 Go'), (7, 'Mémoire', '256 Go'),
 (1, 'SIM', 'Double SIM'), (3, 'SIM', 'Double SIM'), (4, 'SIM', 'Double SIM'), (5, 'SIM', 'Double SIM'), (7, 'SIM', 'Double SIM');
