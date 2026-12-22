<?php
// Tests des données de l'accueil (lot 6).  Lancer : php tests/accueil_test.php
require __DIR__ . '/outils.php';
require __DIR__ . '/../includes/accueil.php';

$ids = '9601, 9602, 9603, 9604';
$nettoyer = fn() => $conn->query("DELETE FROM products WHERE product_id IN ($ids)");
$nettoyer();
// Smartphones (cat 1) : un deal en cours, un expiré, un sans date, un épuisé.
$conn->query("INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_stock, product_deal_fin) VALUES
  (9601, 1, 16, 'Deal en cours', 50000, 70000, '', 'x.svg', '', 5, DATE_ADD(NOW(), INTERVAL 2 HOUR)),
  (9602, 1, 16, 'Deal expiré', 50000, 70000, '', 'x.svg', '', 5, DATE_SUB(NOW(), INTERVAL 1 MINUTE)),
  (9603, 1, 16, 'Sans date', 50000, 70000, '', 'x.svg', '', 5, NULL),
  (9604, 1, 16, 'Deal épuisé', 50000, 70000, '', 'x.svg', '', 0, DATE_ADD(NOW(), INTERVAL 1 HOUR))");

echo "Super deals" . PHP_EOL;
$deals = accueil_super_deals($conn, 100);
$ids_deals = array_column($deals, 'id');
verifier(in_array(9601, $ids_deals, true), "un deal en cours apparaît");
verifier(!in_array(9602, $ids_deals, true), "un deal expiré n'apparaît jamais");
verifier(!in_array(9603, $ids_deals, true), "un produit sans date de fin n'est pas un deal");
verifier(!in_array(9604, $ids_deals, true), "un deal épuisé n'apparaît pas");
$fins = array_column($deals, 'deal_fin');
$triees = $fins; sort($triees);
verifier($fins === $triees, "la fin la plus proche d'abord");
verifier(!array_filter($deals, fn($d) => strtotime($d['deal_fin']) <= time()), "aucune fin passée dans la liste");
verifier(count(accueil_super_deals($conn, 2)) <= 2, "le nombre demandé est respecté");
$d = $deals[array_search(9601, $ids_deals, true)];
verifier($d['remise_pct'] === 29 && $d['deal_fin_ts'] > time(), "un deal porte sa remise et sa fin (horodatage)");

echo "Catégories en ronds" . PHP_EOL;
$cats = accueil_categories($conn);
verifier(count($cats) === 12, "12 ronds de catégories");
verifier(array_column($cats, 'slug') === ACCUEIL_CATEGORIES, "dans l'ordre de la maquette");
verifier(!array_filter($cats, fn($c) => !$c['image'] || !$c['nom']), "chacun a un nom et une image");

echo "Rangées par rayon" . PHP_EOL;
$rangees = accueil_rangees($conn, 5);
verifier(count($rangees) >= 6, "une rangée par rayon qui a des produits");
$ok = true;
foreach ($rangees as $r) {
    $permis = catalogue_categorie_par_slug($conn, $r['rayon']['slug'])['ids'];
    foreach ($r['produits'] as $p) $ok = $ok && in_array($p['categorie_id'], $permis, true);
    $ok = $ok && count($r['produits']) >= 1 && count($r['produits']) <= 5;
}
verifier($ok, "chaque rangée ne montre que des produits de son rayon (1 à 5)");

echo "Marques et bannières" . PHP_EOL;
$marques = accueil_marques($conn);
verifier($marques && !in_array('Générique', array_column($marques, 'nom'), true), "les marques sans « Générique »");
verifier(!array_filter($marques, fn($m) => $m['nb'] < 1), "seulement les marques qui ont des produits");
verifier(count(VOLTA_BANNIERES) === 3 && !array_filter(VOLTA_BANNIERES, fn($b) => empty($b['titre']) || empty($b['lien'])), "3 bannières, chacune avec un titre et un lien");

$nettoyer();
bilan();
