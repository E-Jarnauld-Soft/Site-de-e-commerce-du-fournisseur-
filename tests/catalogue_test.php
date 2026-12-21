<?php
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
verifier(count($cats) === 6, "6 univers (catégories)");
verifier($cats[0]['nom'] === 'Électronique', "les catégories sont traduites en français");

$marques = catalogue_marques($conn);
verifier(count($marques) === 12, "12 marques");

$p1 = catalogue_produits($conn, ['page' => 1]);
verifier($p1['total'] === 16, "16 produits au total");
verifier(count($p1['items']) === 9, "9 produits par page");
verifier($p1['pages'] === 2, "2 pages");
verifier(count(catalogue_produits($conn, ['page' => 2])['items']) === 7, "7 produits en page 2");

$elec = catalogue_produits($conn, ['cat' => 1]);
verifier($elec['total'] === 6, "6 produits en Électronique");

$apple = catalogue_produits($conn, ['brand' => 3]);
verifier($apple['total'] === 2, "2 produits Apple");

$rech = catalogue_produits($conn, ['q' => 'football']);
verifier($rech['total'] === 2, "la recherche « football » trouve 2 produits");

$injection = catalogue_produits($conn, ['q' => "' OR '1'='1"]);
verifier($injection['total'] === 0, "une tentative d'injection SQL ne renvoie rien");

$tri = catalogue_produits($conn, ['sort' => 'price_asc']);
$prix = array_column($tri['items'], 'prix');
$trie = $prix; sort($trie);
verifier($prix === $trie, "le tri par prix croissant fonctionne");

$item = $p1['items'][0];
verifier(isset($item['id'], $item['titre'], $item['prix'], $item['image'], $item['categorie']), "un produit a id, titre, prix, image, catégorie");

$detail = catalogue_produit($conn, 3);
verifier($detail !== null && $detail['titre'] === 'iPad', "le détail du produit 3 est l'iPad");
verifier(catalogue_produit($conn, 999) === null, "un produit inexistant renvoie null");

verifier(prix_fcfa(25000) === '25 000 FCFA', "prix formaté en FCFA");
verifier(prix_fcfa(700) === '700 FCFA', "petit prix formaté en FCFA");

echo PHP_EOL . ($echecs === 0 ? "Tous les tests passent." : "$echecs test(s) en échec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
