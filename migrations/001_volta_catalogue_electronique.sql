-- ════════════════════════════════════════════════════════════════
-- Migration 001 — Volta : catalogue de boutique électronique
-- À lancer APRÈS l'import de db.sql :
--   mysql -u root amaclone < migrations/001_volta_catalogue_electronique.sql
-- ATTENTION : remplace tous les produits, catégories et marques,
-- et vide les paniers (ils pointaient vers les anciens produits).
-- ════════════════════════════════════════════════════════════════

-- 1) Tout passer en UTF-8 complet (accents, symboles)
ALTER DATABASE amaclone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE brands           CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE categories       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE products         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE cart             CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE customer_order   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE received_payment CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE user_info        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2) Nouvelles colonnes
ALTER TABLE products ADD COLUMN product_condition VARCHAR(20) NOT NULL DEFAULT 'neuf';

-- 3) Catalogue
DELETE FROM cart;
DELETE FROM products;
DELETE FROM categories;
DELETE FROM brands;

INSERT INTO categories (cat_id, cat_title) VALUES
 (1, 'Smartphones'), (2, 'Ordinateurs'), (3, 'Tablettes'), (4, 'Audio'),
 (5, 'Montres connectées'), (6, 'TV & Image'), (7, 'Gaming'), (8, 'Accessoires');

INSERT INTO brands (brand_id, brand_title) VALUES
 (1, 'Samsung'), (2, 'Apple'), (3, 'Sony'), (4, 'LG'), (5, 'HP'), (6, 'Lenovo'),
 (7, 'Xiaomi'), (8, 'Tecno'), (9, 'JBL'), (10, 'Nintendo'), (11, 'Anker'), (12, 'Infinix');

-- Prix indicatifs en FCFA : à ajuster selon vos fournisseurs.
INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_desc, product_image, product_keywords, product_condition) VALUES
 ( 1, 1,  1, 'Galaxy S Duos 2',          35000, 'Double SIM, écran 4 pouces, idéal en téléphone de secours. Reconditionné et testé.', 'samsungduos.JPG', 'samsung galaxy smartphone double sim', 'reconditionne'),
 ( 2, 1,  2, 'iPhone 5s',                55000, 'Le format compact d''Apple avec Touch ID. Reconditionné, batterie contrôlée.', 'iphonemobile.JPG', 'apple iphone smartphone ios', 'reconditionne'),
 ( 3, 1,  4, 'Aqua 2',                   30000, 'Smartphone Android simple et robuste. Reconditionné et testé.', 'lgaqua.JPG', 'lg smartphone android', 'reconditionne'),
 ( 4, 1,  1, 'Galaxy A15',              105000, 'Écran Super AMOLED 6,5 pouces, 128 Go, grande autonomie.', 'illustrations/galaxy-a15.svg', 'samsung galaxy smartphone android amoled', 'neuf'),
 ( 5, 1,  8, 'Spark 20',                 75000, 'Écran 6,6 pouces, 128 Go, triple capteur photo.', 'illustrations/spark-20.svg', 'tecno smartphone android', 'neuf'),
 ( 6, 1,  2, 'iPhone 13',               395000, 'Puce A15 Bionic, double capteur 12 Mpx, 128 Go.', 'illustrations/iphone-13.svg', 'apple iphone smartphone ios', 'neuf'),
 ( 7, 1, 12, 'Hot 40i',                  70000, 'Écran 6,56 pouces 90 Hz, 128 Go, charge rapide.', 'illustrations/hot-40i.svg', 'infinix smartphone android', 'neuf'),
 ( 8, 2,  3, 'Vaio',                    150000, 'Ordinateur portable pour la bureautique. Reconditionné, clavier et écran vérifiés.', 'vaio.JPG', 'sony vaio ordinateur portable laptop', 'reconditionne'),
 ( 9, 2,  5, 'HP 250 G9',               285000, 'Intel Core i5, 8 Go de RAM, SSD 256 Go, écran 15,6 pouces.', 'illustrations/hp-250-g9.svg', 'hp ordinateur portable laptop bureautique', 'neuf'),
 (10, 2,  6, 'IdeaPad Slim 3',          330000, 'AMD Ryzen 5, 8 Go de RAM, SSD 512 Go, châssis fin.', 'illustrations/ideapad-slim-3.svg', 'lenovo ordinateur portable laptop', 'neuf'),
 (11, 2,  2, 'MacBook Air M1',          550000, 'Puce Apple M1, 8 Go, SSD 256 Go, silencieux et autonome.', 'illustrations/macbook-air-m1.svg', 'apple macbook ordinateur portable laptop', 'neuf'),
 (12, 3,  2, 'iPad',                    120000, 'Tablette Apple écran Retina. Reconditionnée et testée.', 'iPad.jpg', 'apple ipad tablette ios', 'reconditionne'),
 (13, 3,  1, 'Galaxy Tab',               65000, 'Tablette Android 10 pouces pour la vidéo et la lecture. Reconditionnée.', 'samsungtab.JPG', 'samsung galaxy tablette android', 'reconditionne'),
 (14, 3,  1, 'Galaxy Tab A9',           120000, 'Écran 8,7 pouces, 64 Go, son Dolby Atmos.', 'illustrations/galaxy-tab-a9.svg', 'samsung galaxy tablette android', 'neuf'),
 (15, 3,  7, 'Redmi Pad SE',            140000, 'Écran 11 pouces 90 Hz, quatre haut-parleurs, 128 Go.', 'illustrations/redmi-pad-se.svg', 'xiaomi redmi tablette android', 'neuf'),
 (16, 4,  9, 'Flip 6',                   75000, 'Enceinte Bluetooth étanche, son puissant, 12 h d''autonomie.', 'illustrations/flip-6.svg', 'jbl enceinte bluetooth audio', 'neuf'),
 (17, 4,  3, 'WH-CH520',                 38000, 'Casque sans fil léger, jusqu''à 50 h d''écoute.', 'illustrations/wh-ch520.svg', 'sony casque bluetooth audio', 'neuf'),
 (18, 4,  1, 'Galaxy Buds FE',           55000, 'Écouteurs sans fil à réduction de bruit active.', 'illustrations/galaxy-buds-fe.svg', 'samsung galaxy ecouteurs bluetooth audio', 'neuf'),
 (19, 4,  7, 'Redmi Buds 5',             25000, 'Écouteurs sans fil, réduction de bruit, boîtier compact.', 'illustrations/redmi-buds-5.svg', 'xiaomi redmi ecouteurs bluetooth audio', 'neuf'),
 (20, 5,  7, 'Smart Band 8',             22000, 'Bracelet connecté : sommeil, cœur, sport, 16 jours d''autonomie.', 'illustrations/smart-band-8.svg', 'xiaomi bracelet montre connectee sport', 'neuf'),
 (21, 5,  2, 'Apple Watch SE',          175000, 'Suivi d''activité, notifications et détection des chutes.', 'illustrations/apple-watch-se.svg', 'apple watch montre connectee', 'neuf'),
 (22, 5,  1, 'Galaxy Watch6',           165000, 'Montre Wear OS, suivi du sommeil et de la santé.', 'illustrations/galaxy-watch6.svg', 'samsung galaxy montre connectee', 'neuf'),
 (23, 6,  1, 'Smart TV 43" Crystal UHD', 240000, 'Téléviseur 4K, Smart TV avec Netflix et YouTube intégrés.', 'illustrations/tv-43-crystal.svg', 'samsung television tv 4k smart tv', 'neuf'),
 (24, 6,  4, 'Smart TV 32" HD',          135000, 'Téléviseur HD webOS, idéal pour la chambre.', 'illustrations/tv-32-hd.svg', 'lg television tv smart tv', 'neuf'),
 (25, 7,  3, 'Manette DualSense',         50000, 'Manette sans fil PS5 avec retour haptique.', 'illustrations/dualsense.svg', 'sony playstation ps5 manette gaming', 'neuf'),
 (26, 7, 10, 'Switch OLED',              245000, 'Console hybride, écran OLED 7 pouces, à jouer partout.', 'illustrations/switch-oled.svg', 'nintendo switch console gaming', 'neuf'),
 (27, 8, 11, 'PowerCore 20 000 mAh',      25000, 'Batterie externe : plusieurs recharges de téléphone.', 'illustrations/powercore.svg', 'anker batterie externe powerbank accessoire', 'neuf'),
 (28, 8,  1, 'Chargeur rapide 25 W',      12000, 'Chargeur secteur USB-C, charge ultra-rapide.', 'illustrations/chargeur-25w.svg', 'samsung chargeur usb-c accessoire', 'neuf');

ALTER TABLE categories AUTO_INCREMENT = 9;
ALTER TABLE brands AUTO_INCREMENT = 13;
ALTER TABLE products AUTO_INCREMENT = 29;
