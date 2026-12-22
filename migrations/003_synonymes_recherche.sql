-- Volta : synonymes que les clients tapent vraiment dans la recherche.
-- Sans eux, « téléphone » ou « télévision » ne trouvent rien.
-- À appliquer une fois : mysql --default-character-set=utf8mb4 -u root amaclone < migrations/003_synonymes_recherche.sql
SET NAMES utf8mb4;

UPDATE products SET product_keywords = CONCAT(product_keywords, ' téléphone telephone portable mobile') WHERE product_cat = 1 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%téléphone%';
UPDATE products SET product_keywords = CONCAT(product_keywords, ' ordinateur portable pc laptop')       WHERE product_cat = 2 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%laptop%';
UPDATE products SET product_keywords = CONCAT(product_keywords, ' tablette')                          WHERE product_cat = 3 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%tablette%';
UPDATE products SET product_keywords = CONCAT(product_keywords, ' son musique écouteurs')             WHERE product_cat = 4 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%musique%';
UPDATE products SET product_keywords = CONCAT(product_keywords, ' montre bracelet')                   WHERE product_cat = 5 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%montre%';
UPDATE products SET product_keywords = CONCAT(product_keywords, ' télévision television téléviseur tv') WHERE product_cat = 6 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%télévision%';
UPDATE products SET product_keywords = CONCAT(product_keywords, ' jeux vidéo console manette')        WHERE product_cat = 7 AND product_keywords COLLATE utf8mb4_bin NOT LIKE '%console%';
