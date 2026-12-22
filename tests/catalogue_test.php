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
$ventes_avant = array_column(catalogue_meilleures_ventes($conn, 4), 'id');
mysqli_query($conn, "INSERT INTO commandes (reference, uid, nom, telephone, mode_livraison, mode_paiement, sous_total, total) VALUES ('TEST-VENTES', 0, 'Test', '', 'domicile', 'livraison', 0, 0)");
$id_test = mysqli_insert_id($conn);
mysqli_query($conn, "INSERT INTO commande_lignes (commande_id, product_id, titre, prix_unitaire, quantite) VALUES ($id_test, 16, 'Flip 6', 75000, 50)");
$ventes = catalogue_meilleures_ventes($conn, 4);
mysqli_query($conn, "UPDATE commandes SET statut = 'annulee' WHERE id = $id_test");
$ventes_annulee = array_column(catalogue_meilleures_ventes($conn, 4), 'id');
mysqli_query($conn, "DELETE FROM commande_lignes WHERE commande_id = $id_test");
mysqli_query($conn, "DELETE FROM commandes WHERE id = $id_test");
verifier($ventes_annulee === $ventes_avant, "une commande annulée ne compte plus dans les ventes");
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

echo PHP_EOL . "Filtres" . PHP_EOL;
// Données propres au test : une sous-catégorie sous « Mode » et 4 produits A, B, C, D.
$nettoyer_filtres = function () use ($conn) {
    mysqli_query($conn, "DELETE FROM product_attributes WHERE product_id BETWEEN 9001 AND 9004");
    mysqli_query($conn, "DELETE FROM products WHERE product_id BETWEEN 9001 AND 9004");
    mysqli_query($conn, "DELETE FROM categories WHERE cat_id = 990");
};
$nettoyer_filtres();
mysqli_query($conn, "INSERT INTO categories (cat_id, cat_title, parent_id, slug, ordre) VALUES (990, 'Test filtres', 107, 'test-filtres', 99)");
mysqli_query($conn, "INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_condition, product_stock, product_created_at) VALUES
  (9001, 990, 1, 'Produit A', 100000, 125000, '', 'a.svg', '', 'neuf', 5, '2026-01-04'),
  (9002, 990, 1, 'Produit B',  50000, NULL,   '', 'b.svg', '', 'neuf', 0, '2026-01-03'),
  (9003, 990, 8, 'Produit C',  80000, NULL,   '', 'c.svg', '', 'neuf', 3, '2026-01-02'),
  (9004, 990, 8, 'Produit D',  30000, NULL,   '', 'd.svg', '', 'occasion', 2, '2026-01-01')");
mysqli_query($conn, "INSERT INTO product_attributes (product_id, nom, valeur) VALUES (9001, 'Mémoire', '128 Go'), (9002, 'Mémoire', '64 Go'), (9003, 'Mémoire', '128 Go')");
$ids_test = catalogue_categorie_par_slug($conn, 'test-filtres')['ids'];
$titres = fn($r) => array_column($r['items'], 'titre');
$f = fn(array $extra = []) => catalogue_filtrer($conn, ['ids' => $ids_test] + $extra);

verifier($f()['total'] === 4, "la sous-catégorie de test contient 4 produits");
$mode = catalogue_filtrer($conn, ['ids' => catalogue_categorie_par_slug($conn, 'mode')['ids'], 'par_page' => 100]);
verifier(count(array_intersect(['Produit A', 'Produit B', 'Produit C', 'Produit D'], $titres($mode))) === 4, "filtrer sur le rayon « Mode » montre aussi les produits de ses sous-rayons");
verifier($f(['marques' => [1, 8]])['total'] === 4, "deux marques cochées s'additionnent");
verifier($titres($f(['marques' => [1], 'attributs' => ['Mémoire' => ['128 Go']]])) === ['Produit A'], "marque et mémoire se restreignent : Samsung + 128 Go → A");
$sam = $f(['marques' => [1]]);
$nb_marque = array_column($sam['facettes']['marques'], 'nb', 'nom');
verifier(($nb_marque['Tecno'] ?? 0) === 2, "avec Samsung coché, Tecno garde son compteur (2)");
$nb_mem = array_column($sam['facettes']['attributs']['Mémoire'] ?? [], 'nb', 'valeur');
verifier(($nb_mem['128 Go'] ?? 0) === 1 && ($nb_mem['64 Go'] ?? 0) === 1, "les compteurs de mémoire tiennent compte de la marque cochée");
verifier($titres($f(['prix_min' => 40000, 'prix_max' => 90000, 'tri' => 'prix_asc'])) === ['Produit B', 'Produit C'], "fourchette de prix 40 000 – 90 000 → B et C");
verifier($f(['dispo' => true])['total'] === 3 && !in_array('Produit B', $titres($f(['dispo' => true])), true), "« En stock » écarte B (stock 0)");
verifier($titres($f(['tri' => 'prix_asc'])) === ['Produit D', 'Produit B', 'Produit C', 'Produit A'], "tri par prix croissant : D, B, C, A");
verifier($titres($f(['etats' => ['occasion']])) === ['Produit D'], "filtre « Occasion » → D");
$a = array_values(array_filter($f()['items'], fn($p) => $p['titre'] === 'Produit A'))[0];
verifier($a['remise_pct'] === 20 && $a['ancien_prix_texte'] === '125 000 FCFA' && $a['en_stock'] === true, "A : remise de 20 %, ancien prix 125 000 FCFA, en stock");
$loin = $f(['page' => 999]);
verifier($loin['page'] === $loin['pages'], "une page trop loin ramène à la dernière");
verifier($f(['par_page' => 7])['par_page'] === 40, "un nombre par page farfelu retombe à 40");
verifier($f(['tri' => 'xyz'])['total'] === 4, "un tri inconnu ne casse rien");
verifier($f(['prix_min' => 'abc'])['total'] === 4, "un prix illisible est ignoré");
verifier($f(['q' => "' OR '1'='1"])['total'] === 0, "une recherche piégée ne renvoie rien");
$nettoyer_filtres();

echo PHP_EOL . "Fiche produit" . PHP_EOL;
verifier(catalogue_echeance_3x(98000) === 32667, "3 × 32 667 pour 98 000 FCFA");
verifier(catalogue_echeance_3x(49999) === null, "pas de paiement en 3 fois sous 50 000");
verifier(catalogue_echeance_3x(50000) === 16667, "paiement en 3 fois dès 50 000 (16 667)");
$nettoyer_fiche = function () use ($conn) {
    mysqli_query($conn, "DELETE FROM avis WHERE product_id = 4 AND user_id IN (990001, 990002)");
    mysqli_query($conn, "DELETE FROM product_images WHERE product_id = 4 AND chemin LIKE 'test/%'");
};
$nettoyer_fiche();
$fiche = catalogue_fiche($conn, 4);
verifier($fiche !== null && $fiche['titre'] === 'Galaxy A15', "la fiche du produit 4 est le Galaxy A15");
verifier($fiche['note_moyenne'] === null && $fiche['nb_avis'] === 0, "sans avis : pas de note, 0 avis");
verifier($fiche['images'] === [$fiche['image']], "sans photos en plus : seulement l'image principale");
verifier(in_array(['nom' => 'Mémoire', 'valeur' => '128 Go'], $fiche['attributs'], true), "les caractéristiques reprennent la mémoire (128 Go)");
verifier($fiche['echeance_3x'] === 35000, "105 000 FCFA → 3 × 35 000");
mysqli_query($conn, "INSERT INTO avis (product_id, user_id, note, texte) VALUES (4, 990001, 5, 'Très bon'), (4, 990002, 4, 'Bien')");
mysqli_query($conn, "INSERT INTO product_images (product_id, chemin, ordre) VALUES (4, 'test/dos.svg', 2), (4, 'test/face.svg', 1)");
$fiche = catalogue_fiche($conn, 4);
verifier($fiche['note_moyenne'] === 4.5 && $fiche['nb_avis'] === 2, "deux avis (5 et 4) → 4,5 sur 2 avis");
verifier(array_slice($fiche['images'], 1) === ['assets/prod_images/test/face.svg', 'assets/prod_images/test/dos.svg'], "les photos en plus suivent l'image principale, dans l'ordre");
verifier(count($fiche['avis']) === 2 && $fiche['avis'][0]['note'] >= 1, "la fiche liste les avis");
$doublon = @mysqli_query($conn, "INSERT INTO avis (product_id, user_id, note, texte) VALUES (4, 990001, 3, 'Encore')");
verifier($doublon === false, "un client ne laisse qu'un avis par produit");
$nettoyer_fiche();
verifier(catalogue_fiche($conn, 99999) === null, "un produit inexistant n'a pas de fiche");
$lies = catalogue_lies($conn, 4);
verifier(count($lies) === 5 && !in_array(4, array_column($lies, 'id'), true), "5 produits liés, jamais le produit lui-même");
verifier($lies[0]['categorie'] === 'Smartphones', "les produits du même sous-rayon viennent d'abord");
$lies_ipad = array_column(catalogue_lies($conn, 12, 20), 'categorie');
verifier(in_array('Smartphones', $lies_ipad, true) && $lies_ipad[0] === 'Tablettes', "puis ceux du même rayon (iPad → tablettes, puis téléphones)");

echo PHP_EOL . "WhatsApp" . PHP_EOL;
require_once __DIR__ . '/../includes/config.php';
$p_wa = ['titre' => 'Galaxy A15', 'prix_texte' => '105 000 FCFA'];
$lien = volta_lien_whatsapp($p_wa, 'http://localhost:8000/produit.php?id=4', '+237 699 00 00 00');
verifier(str_starts_with((string) $lien, 'https://wa.me/237699000000?text='), "le lien wa.me garde seulement les chiffres du numéro");
$message = rawurldecode(substr((string) $lien, strlen('https://wa.me/237699000000?text=')));
verifier(str_contains($message, 'Galaxy A15') && str_contains($message, '105 000 FCFA') && str_contains($message, 'produit.php?id=4'), "le message reprend le nom, le prix et l'adresse de la fiche");
verifier(volta_lien_whatsapp($p_wa, 'x', '') === null, "sans numéro configuré, pas de lien (bouton masqué)");

verifier(prix_fcfa(25000) === '25 000 FCFA', "prix formaté en FCFA");
verifier(prix_fcfa(700) === '700 FCFA', "petit prix formaté en FCFA");

echo PHP_EOL . ($echecs === 0 ? "Tous les tests passent." : "$echecs test(s) en échec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
