<?php
// Les tests modifient la base : ils ne s'exécutent qu'en ligne de commande, jamais par le web.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Tests de la couche catalogue (base locale « amaclone » importée depuis db.sql).
// Lancer : php tests/catalogue_test.php
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/catalogue.php';

$echecs = 0;
function verifier($condition, $message) {
    global $echecs;
    echo ($condition ? "  OK    " : "  ECHEC ") . $message . PHP_EOL;
    if (!$condition) $echecs++;
}

echo "Catalogue" . PHP_EOL;

$cats = catalogue_categories($conn);
verifier(count($cats) === 27, "27 catégories : 8 rayons et 19 sous-rayons");
verifier($cats[0]['nom'] === 'Smartphones', "le premier univers est « Smartphones »");

$marques = catalogue_marques($conn);
verifier(count($marques) === 16, "16 marques");

$p1 = catalogue_produits($conn, ['page' => 1]);
verifier($p1['total'] === 40, "40 produits au total (28 appareils + 12 de démonstration)");
verifier(count($p1['items']) === 9, "9 produits par page");
verifier($p1['pages'] === 5, "5 pages");
verifier(count(catalogue_produits($conn, ['page' => 5])['items']) === 4, "4 produits en page 5");

$phones = catalogue_produits($conn, ['cat' => 1]);
verifier($phones['total'] === 7, "7 smartphones");

$apple = catalogue_produits($conn, ['brand' => 2]);
verifier($apple['total'] === 5, "5 produits Apple");

$rech = catalogue_produits($conn, ['q' => 'galaxy']);
verifier($rech['total'] === 6, "la recherche « galaxy » trouve 6 produits");

$recond = array_filter(catalogue_tous($conn), fn($p) => $p['etat'] === 'reconditionne');
verifier(count($recond) === 6, "6 produits reconditionnés (les photos d'origine)");

$injection = catalogue_produits($conn, ['q' => "' OR '1'='1"]);
verifier($injection['total'] === 0, "une tentative d'injection SQL ne renvoie rien");

$tri = catalogue_produits($conn, ['sort' => 'price_asc']);
$prix = array_column($tri['items'], 'prix');
$trie = $prix; sort($trie);
verifier($prix === $trie, "le tri par prix croissant fonctionne");

$item = $p1['items'][0];
verifier(isset($item['id'], $item['titre'], $item['prix'], $item['image'], $item['categorie']), "un produit a id, titre, prix, image, catégorie");

$detail = catalogue_produit($conn, 12);
verifier($detail !== null && $detail['titre'] === 'iPad', "le détail du produit 12 est l'iPad");
verifier($detail['etat'] === 'reconditionne', "l'iPad est marqué reconditionné");
verifier(catalogue_produit($conn, 999) === null, "un produit inexistant renvoie null");

echo PHP_EOL . "Meilleures ventes" . PHP_EOL;
// Une commande fictive : 50 Flip 6 (produit 16) doit le placer en tête.
mysqli_query($conn, "INSERT INTO customer_order (uid, pid, p_name, p_price, p_qty, p_status, tr_id) VALUES (0, 16, 'Flip 6', 75000, 50, 'CONFIRMEE', 'TEST-VENTES')");
$ventes = catalogue_meilleures_ventes($conn, 4);
mysqli_query($conn, "DELETE FROM customer_order WHERE tr_id = 'TEST-VENTES'");
verifier(count($ventes) === 4, "4 meilleures ventes");
verifier($ventes[0]['id'] === 16, "le produit le plus commandé arrive en tête");
verifier(count(array_unique(array_column($ventes, 'id'))) === 4, "aucun produit en double");
verifier(count(catalogue_meilleures_ventes($conn, 99)) === 40, "jamais plus que le catalogue : les produits jamais vendus complètent la liste");
verifier(isset(catalogue_tous($conn)[0]['mots']), "un produit expose ses mots-clés pour la recherche");
$tous = catalogue_tous($conn);
$avec = fn($mot) => count(array_filter($tous, fn($p) => str_contains($p['mots'], $mot)));
verifier($avec('téléphone') === 7, "les 7 smartphones répondent à « téléphone »");
verifier($avec('télévision') === 2, "les 2 TV répondent à « télévision »");
verifier($avec('laptop') === 4, "les 4 ordinateurs répondent à « laptop »");

echo PHP_EOL . "Schéma (migration 004)" . PHP_EOL;
$colonne = fn($table, $col) => mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM $table LIKE '$col'")) === 1;
foreach (['parent_id', 'slug', 'icone', 'ordre'] as $c) verifier($colonne('categories', $c), "categories a la colonne $c");
foreach (['product_old_price', 'product_stock', 'product_created_at', 'product_deal_fin'] as $c) verifier($colonne('products', $c), "products a la colonne $c");
verifier(mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'product_attributes'")) === 1, "la table product_attributes existe");
$rayons = $colonne('categories', 'parent_id')
    ? array_column(mysqli_fetch_all(mysqli_query($conn, "SELECT slug FROM categories WHERE parent_id IS NULL ORDER BY ordre, cat_title"), MYSQLI_ASSOC), 'slug')
    : [];
verifier($rayons === ['telephones-tablettes', 'electronique', 'electromenager', 'informatique', 'maison-bureau', 'beaute-sante', 'mode', 'jeux-jouets'], "les 8 rayons, dans l'ordre de la maquette");
$orphelins = $colonne('categories', 'parent_id')
    ? (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM products p JOIN categories c ON c.cat_id = p.product_cat WHERE p.product_id <= 28 AND c.parent_id IS NULL"))[0]
    : -1;
verifier($orphelins === 0, "les 28 appareils d'origine sont tous rangés dans un sous-rayon");
$anciennes = mysqli_fetch_all(mysqli_query($conn, "SELECT cat_id FROM categories WHERE cat_id BETWEEN 1 AND 8"), MYSQLI_ASSOC);
verifier(count($anciennes) === 8, "les catégories 1 à 8 gardent leur numéro (paniers et commandes intacts)");

echo PHP_EOL . "Rayons" . PHP_EOL;
$arbre = catalogue_rayons($conn);
verifier(count($arbre) === 8 && $arbre[0]['slug'] === 'telephones-tablettes', "8 rayons, « Téléphones & tablettes » en premier");
$tel = $arbre[0];
$smart = array_values(array_filter($tel['enfants'], fn($e) => $e['slug'] === 'smartphones'))[0] ?? null;
verifier($smart !== null && $smart['nb'] >= 1, "le rayon téléphones contient les smartphones, avec leur nombre de produits");
$cat_tel = catalogue_categorie_par_slug($conn, 'telephones-tablettes');
verifier($cat_tel !== null && $smart !== null && in_array($smart['id'], $cat_tel['ids'], true), "un rayon englobe les ids de ses sous-rayons");
verifier(catalogue_categorie_par_slug($conn, 'smartphones')['parent']['slug'] === 'telephones-tablettes', "un sous-rayon connaît son rayon");
verifier(catalogue_categorie_par_slug($conn, 'smartphones')['ids'] === [1], "un sous-rayon ne contient que lui-même");
verifier(catalogue_categorie_par_slug($conn, "x' OR 1=1 -- ") === null, "une adresse piégée ne trouve aucune catégorie");

verifier(prix_fcfa(25000) === '25 000 FCFA', "prix formaté en FCFA");
verifier(prix_fcfa(700) === '700 FCFA', "petit prix formaté en FCFA");

echo PHP_EOL . ($echecs === 0 ? "Tous les tests passent." : "$echecs test(s) en échec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
