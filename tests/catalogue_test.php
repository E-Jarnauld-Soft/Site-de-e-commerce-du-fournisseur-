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
verifier(count($cats) === 8, "8 univers high-tech");
verifier($cats[0]['nom'] === 'Smartphones', "le premier univers est « Smartphones »");

$marques = catalogue_marques($conn);
verifier(count($marques) === 12, "12 marques");

$p1 = catalogue_produits($conn, ['page' => 1]);
verifier($p1['total'] === 28, "28 produits au total");
verifier(count($p1['items']) === 9, "9 produits par page");
verifier($p1['pages'] === 4, "4 pages");
verifier(count(catalogue_produits($conn, ['page' => 4])['items']) === 1, "1 produit en page 4");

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
verifier(count(catalogue_meilleures_ventes($conn, 99)) === 28, "jamais plus que le catalogue : les produits jamais vendus complètent la liste");
verifier(isset(catalogue_tous($conn)[0]['mots']), "un produit expose ses mots-clés pour la recherche");
$tous = catalogue_tous($conn);
$avec = fn($mot) => count(array_filter($tous, fn($p) => str_contains($p['mots'], $mot)));
verifier($avec('téléphone') === 7, "les 7 smartphones répondent à « téléphone »");
verifier($avec('télévision') === 2, "les 2 TV répondent à « télévision »");
verifier($avec('laptop') === 4, "les 4 ordinateurs répondent à « laptop »");

verifier(prix_fcfa(25000) === '25 000 FCFA', "prix formaté en FCFA");
verifier(prix_fcfa(700) === '700 FCFA', "petit prix formaté en FCFA");

echo PHP_EOL . ($echecs === 0 ? "Tous les tests passent." : "$echecs test(s) en échec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
