-- ════════════════════════════════════════════════════════════════
-- Migration 011 — La boutique s'appelle JU TECH SARL : noms des points relais
--   mysql -u root --default-character-set=utf8mb4 amaclone < migrations/011_marque_jutech.sql
-- Rejouable. Les numéros des nouvelles commandes commencent par JUT- (les anciennes gardent VLT-).
-- ════════════════════════════════════════════════════════════════
UPDATE points_relais SET nom = REPLACE(nom, 'Volta ', 'JU TECH ') WHERE nom LIKE 'Volta %';
