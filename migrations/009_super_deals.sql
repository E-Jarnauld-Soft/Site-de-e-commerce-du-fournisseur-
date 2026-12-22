-- ════════════════════════════════════════════════════════════════
-- Migration 009 — Super deals de démonstration
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/009_super_deals.sql
-- Rejouable. Les produits remisés (ancien prix) deviennent des « Super deals » jusqu'au 31/01/2027 ;
-- la boutique règle ensuite product_deal_fin produit par produit (NULL = pas de deal).
-- ════════════════════════════════════════════════════════════════
UPDATE products SET product_deal_fin = '2027-01-31 23:59:59'
WHERE product_deal_fin IS NULL AND product_old_price IS NOT NULL AND product_old_price > product_price;
