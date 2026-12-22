<?php
// Tests du calcul et du passage de commande (lot 4).  Lancer : php tests/commande_test.php
require __DIR__ . '/outils.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/commande.php';

// Produits de test : prix et stocks connus.
$produits_test = "9201, 9202, 9203, 9204";
$nettoyer_produits = function () use ($conn, $produits_test) {
    $conn->query("DELETE FROM cart WHERE p_id IN ($produits_test)");
    $conn->query("DELETE FROM products WHERE product_id IN ($produits_test)");
};
$emails = ['test.commande@volta.test', 'test.commande2@volta.test'];
foreach ($emails as $em) nettoyer_client_test($conn, $em);
$nettoyer_produits();
$conn->query("INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_stock) VALUES
  (9201, 990, 16, 'Test 30 000', 30000, NULL, '', 'x.svg', '', 5),
  (9202, 990, 16, 'Test 93 500', 93500, NULL, '', 'x.svg', '', 5),
  (9203, 990, 16, 'Test 200 000', 200000, NULL, '', 'x.svg', '', 5),
  (9204, 990, 16, 'Test dernier', 40000, NULL, '', 'x.svg', '', 1)");

$uids = [];
foreach ($emails as $i => $em) {
    auth_inscrire($conn, ['prenom' => 'Awa', 'nom' => 'Test', 'email' => $em, 'mot_de_passe' => 'Secret-2027!',
        'telephone' => '677000000', 'adresse' => 'Bonamoussadi', 'ville' => 'Douala']);
    $uids[$i] = auth_verifier_identifiants($conn, $em, 'Secret-2027!')['id'];
}
$uid = $uids[0];
$zone = (int) $conn->query("SELECT id FROM zones_livraison WHERE ville = 'Douala' AND quartier = 'Bonamoussadi'")->fetch_row()[0];
$relais = (int) $conn->query("SELECT id FROM points_relais WHERE nom = 'JU TECH Akwa'")->fetch_row()[0];
$domicile = ['mode_livraison' => 'domicile', 'zone_id' => $zone, 'mode_paiement' => 'livraison'];
$contact = ['nom' => 'Awa Test', 'telephone' => '+237 677 00 00 00', 'repere' => 'Derrière la pharmacie'];

echo "Zones de livraison" . PHP_EOL;
verifier($zone > 0, "la zone Douala / Bonamoussadi existe");
$zones = commande_zones($conn);
verifier(isset($zones['Douala'], $zones['Yaoundé']), "les zones sont regroupées par ville");
verifier(count(commande_relais($conn)) >= 2, "au moins deux points relais");

echo "Calcul" . PHP_EOL;
panier_ajouter($conn, $uid, 9201);
$c = commande_calculer($conn, $uid, $domicile);
verifier($c['erreurs'] === [] && $c['frais_livraison'] === 1000 && $c['total'] === 31000, "30 000 à Bonamoussadi → livraison 1 000, total 31 000");
verifier($c['prepaiement'] === 0, "pas de prépaiement sous 150 000");
$c = commande_calculer($conn, $uid, $domicile + ['frais_livraison' => 0, 'total' => 1, 'sous_total' => 1]);
verifier($c['frais_livraison'] === 1000 && $c['total'] === 31000, "des montants envoyés par le client sont ignorés");
$c = commande_calculer($conn, $uid, ['mode_livraison' => 'relais', 'relais_id' => $relais, 'mode_paiement' => 'livraison']);
verifier($c['erreurs'] === [] && $c['frais_livraison'] === 0, "le point relais est gratuit");
verifier(commande_calculer($conn, $uid, ['mode_livraison' => 'domicile', 'zone_id' => 999999, 'mode_paiement' => 'livraison'])['erreurs'] !== [], "un quartier inconnu est refusé");
verifier(commande_calculer($conn, $uid, ['mode_livraison' => 'relais', 'relais_id' => 999999, 'mode_paiement' => 'livraison'])['erreurs'] !== [], "un point relais inconnu est refusé");
$c = commande_calculer($conn, $uid, ['mode_paiement' => 'trois_fois'] + $domicile);
verifier(in_array('Le paiement en 3 fois demande au moins 50 000 FCFA.', $c['erreurs'], true), "le paiement en 3 fois est refusé sous 50 000");
verifier(commande_calculer($conn, $uid, ['mode_paiement' => 'carte'] + $domicile)['erreurs'] !== [], "la carte bancaire n'est pas encore proposée");
verifier(commande_calculer($conn, $uid, ['mode_paiement' => 'bitcoin'] + $domicile)['erreurs'] !== [], "un mode de paiement inconnu est refusé");
$conn->query("UPDATE zones_livraison SET active = 0 WHERE id = $zone");
verifier(commande_calculer($conn, $uid, $domicile)['erreurs'] !== [], "une zone désactivée est refusée");
$conn->query("UPDATE zones_livraison SET active = 1 WHERE id = $zone");
panier_retirer($conn, $uid, 9201);

panier_ajouter($conn, $uid, 9202);
$c = commande_calculer($conn, $uid, $domicile);
verifier($c['frais_livraison'] === 0 && $c['total'] === 93500, "93 500 à Bonamoussadi → livraison offerte");
$c = commande_calculer($conn, $uid, ['mode_paiement' => 'trois_fois'] + $domicile);
verifier($c['erreurs'] === [] && $c['echeance_3x'] === 31167, "en 3 fois : 3 × 31 167");
panier_retirer($conn, $uid, 9202);

panier_ajouter($conn, $uid, 9203);
$c = commande_calculer($conn, $uid, $domicile);
verifier($c['prepaiement'] === 40000, "200 000 payés à la livraison → prépaiement de 40 000");
verifier(commande_calculer($conn, $uid, ['mode_paiement' => 'mobile_money'] + $domicile)['prepaiement'] === 0, "pas de prépaiement si tout est payé par Mobile Money");
panier_retirer($conn, $uid, 9203);

echo "Code promo à la commande" . PHP_EOL;
$conn->query("DELETE FROM codes_promo WHERE code = 'TESTCMD'");
$conn->query("INSERT INTO codes_promo (code, type, valeur, minimum, actif) VALUES ('TESTCMD', 'pourcent', 20, 0, 1)");
panier_ajouter($conn, $uid, 9201, 2);
$c = commande_calculer($conn, $uid, $domicile + ['code' => 'TESTCMD']);
verifier($c['remise'] === 12000, "code de 20 % sur 60 000 → remise de 12 000");
verifier($c['frais_livraison'] === 1000 && $c['total'] === 49000, "48 000 après remise : sous le seuil, la livraison redevient payante (total 49 000)");
panier_retirer($conn, $uid, 9201);

echo "Passer la commande" . PHP_EOL;
verifier(commande_passer($conn, $uid, $domicile + $contact)['ok'] === false, "un panier vide ne crée pas de commande");
panier_ajouter($conn, $uid, 9201, 2);
$r = commande_passer($conn, $uid, $domicile + ['nom' => 'A', 'telephone' => '12']);
verifier($r['ok'] === false && isset($r['erreurs']['nom'], $r['erreurs']['telephone']), "nom et téléphone sont vérifiés");
$r = commande_passer($conn, $uid, ['mode_livraison' => 'domicile', 'zone_id' => 999999, 'mode_paiement' => 'livraison'] + $contact);
verifier($r['ok'] === false && panier_nombre($conn, $uid) === 2, "quartier inconnu : refus, le panier reste intact");
$r = commande_passer($conn, $uid, $domicile + $contact + ['total' => 1]);
verifier($r['ok'] === true && preg_match('/^JUT-\d{6}-[0-9A-F]{6}$/', $r['reference']) === 1, "la commande est passée avec une référence VLT-…");
verifier($r['total'] === 60000, "le total est celui du serveur (60 000, livraison offerte)");
verifier(panier_nombre($conn, $uid) === 0, "le panier est vidé");
verifier((int) $conn->query("SELECT product_stock FROM products WHERE product_id = 9201")->fetch_row()[0] === 3, "le stock baisse de 2 (5 → 3)");
$cmd = commande_par_reference($conn, $uid, $r['reference']);
verifier($cmd !== null && $cmd['statut'] === 'confirmee' && $cmd['telephone'] === '677000000', "la commande est enregistrée, statut confirmée, téléphone normalisé");
verifier(count($cmd['lignes']) === 1 && $cmd['lignes'][0]['quantite'] === 2 && $cmd['lignes'][0]['prix_unitaire'] === 30000, "avec sa ligne : 2 × 30 000");
verifier($cmd['zone'] === 'Bonamoussadi, Douala' && $cmd['repere'] === 'Derrière la pharmacie', "et l'adresse de livraison");
verifier(commande_par_reference($conn, $uids[1], $r['reference']) === null, "un autre client ne voit pas cette commande");
$hist = commandes_du_client($conn, $uid);
verifier(count($hist) === 1 && $hist[0]['reference'] === $r['reference'] && $hist[0]['total'] === 60000, "elle apparaît dans l'historique du client");

echo "Paiement à recevoir" . PHP_EOL;
panier_ajouter($conn, $uid, 9201);
$r = commande_passer($conn, $uid, ['mode_paiement' => 'mobile_money'] + $domicile + $contact);
verifier($r['ok'] && commande_par_reference($conn, $uid, $r['reference'])['statut'] === 'en_attente_paiement', "Mobile Money : la commande attend le paiement avant d'être confirmée");
panier_ajouter($conn, $uid, 9203);
$r = commande_passer($conn, $uid, $domicile + $contact);
$cmd = commande_par_reference($conn, $uid, $r['reference']);
verifier($r['ok'] && $cmd['statut'] === 'en_attente_paiement' && $cmd['prepaiement'] === 40000, "acompte de 40 000 à recevoir : en attente de paiement");
verifier($cmd['statut_texte'] === 'En attente de paiement', "le statut se lit en clair");
panier_ajouter($conn, $uid, 9201);
$r = commande_passer($conn, $uid, $domicile + $contact);
verifier(commande_par_reference($conn, $uid, $r['reference'])['statut'] === 'confirmee', "paiement à la livraison sans acompte : confirmée tout de suite");

echo "Stock" . PHP_EOL;
panier_ajouter($conn, $uid, 9204);
panier_ajouter($conn, $uids[1], 9204);
$premier = commande_passer($conn, $uid, $domicile + $contact);
$second = commande_passer($conn, $uids[1], $domicile + $contact);
verifier($premier['ok'] === true && $second['ok'] === false, "deux clients pour le dernier article : un seul l'obtient");
verifier(str_contains(implode(' ', $second['erreurs']), 'Test dernier'), "le second est prévenu du produit manquant");
verifier(panier_nombre($conn, $uids[1]) === 1, "et son panier reste intact");
verifier((int) $conn->query("SELECT product_stock FROM products WHERE product_id = 9204")->fetch_row()[0] === 0, "le stock ne passe jamais sous 0");

echo "Meilleures ventes" . PHP_EOL;
$ventes = array_column(catalogue_meilleures_ventes($conn, 3), 'id');
verifier(in_array(9201, $ventes, true), "un produit commandé remonte dans les meilleures ventes");

foreach ($emails as $em) nettoyer_client_test($conn, $em);
$conn->query("DELETE FROM codes_promo WHERE code = 'TESTCMD'");
$nettoyer_produits();
bilan();
