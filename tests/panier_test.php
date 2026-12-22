<?php
// Tests du panier et de la commande.  Lancer : php tests/panier_test.php
require __DIR__ . '/outils.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/panier.php';

$email = 'test.panier@volta.test';
nettoyer_client_test($conn, $email);
auth_inscrire($conn, [
    'prenom' => 'Paul', 'nom' => 'Essomba', 'email' => $email, 'mot_de_passe' => 'Secret-2027!',
    'telephone' => '677000000', 'adresse' => 'Bastos', 'ville' => 'Yaoundé',
]);
$uid = auth_verifier_identifiants($conn, $email, 'Secret-2027!')['id'];

echo "Panier" . PHP_EOL;
verifier(panier_nombre($conn, $uid) === 0, "un nouveau client a un panier vide");

verifier(panier_ajouter($conn, $uid, 16) === true, "on ajoute l'enceinte Flip 6 (id 16)");
verifier(panier_ajouter($conn, $uid, 16) === true, "l'ajouter une 2e fois augmente la quantité");
$p = panier_contenu($conn, $uid);
verifier(count($p['lignes']) === 1 && $p['lignes'][0]['quantite'] === 2, "une seule ligne, quantité 2");
verifier($p['total'] === 150000, "total 2 × 75 000 = 150 000");
verifier($p['total_texte'] === '150 000 FCFA', "total formaté en FCFA");
verifier(panier_nombre($conn, $uid) === 2, "le compteur affiche 2 articles");

verifier(panier_ajouter($conn, $uid, 9999) === false, "un produit inexistant n'est pas ajouté");

echo "Le prix vient toujours de la base" . PHP_EOL;
// Même si quelqu'un trafique la table cart, le prix affiché et commandé reste celui du catalogue.
$conn->query("UPDATE cart SET price = 1, total_amount = 1 WHERE user_id = $uid");
$p = panier_contenu($conn, $uid);
verifier($p['lignes'][0]['prix'] === 75000, "le prix unitaire reste 75 000");
verifier($p['total'] === 150000, "le total ne peut pas être trafiqué");

echo "Quantités" . PHP_EOL;
verifier(panier_modifier($conn, $uid, 16, 3) === true, "on passe la quantité à 3");
verifier(panier_contenu($conn, $uid)['total'] === 225000, "total 3 × 75 000");
panier_modifier($conn, $uid, 16, 500);
verifier(panier_contenu($conn, $uid)['lignes'][0]['quantite'] === PANIER_QTE_MAX, "la quantité est plafonnée à " . PANIER_QTE_MAX);
panier_modifier($conn, $uid, 16, -4);
verifier(panier_contenu($conn, $uid)['lignes'][0]['quantite'] === 1, "une quantité négative devient 1");

panier_ajouter($conn, $uid, 28);
verifier(panier_retirer($conn, $uid, 28) === true, "on retire le chargeur");
verifier(count(panier_contenu($conn, $uid)['lignes']) === 1, "il reste une ligne");

echo "Commande" . PHP_EOL;
panier_modifier($conn, $uid, 16, 2);
$commande = panier_commander($conn, $uid);
verifier($commande !== null && $commande['total'] === 150000, "la commande reprend le total de 150 000");
verifier(panier_nombre($conn, $uid) === 0, "le panier est vidé après la commande");
$hist = commandes_du_client($conn, $uid);
verifier(count($hist) === 1 && $hist[0]['reference'] === $commande['reference'], "la commande apparaît dans l'historique");
verifier($hist[0]['lignes'][0]['quantite'] === 2, "avec la bonne quantité");
verifier(panier_commander($conn, $uid) === null, "un panier vide ne crée pas de commande");

echo "Isolation entre clients" . PHP_EOL;
panier_ajouter($conn, $uid, 16);
verifier(panier_nombre($conn, $uid + 100000) === 0, "un autre client ne voit pas ce panier");
verifier(panier_retirer($conn, $uid + 100000, 16) === false, "un autre client ne peut pas le modifier");

echo "Quantité choisie sur la fiche produit" . PHP_EOL;
panier_retirer($conn, $uid, 16);
verifier(panier_ajouter($conn, $uid, 17, 3) === true, "on ajoute 3 casques d'un coup");
verifier(panier_contenu($conn, $uid)['lignes'][0]['quantite'] === 3, "la ligne compte 3 pièces");
panier_modifier($conn, $uid, 17, 8);
panier_ajouter($conn, $uid, 17, 5);
verifier(panier_contenu($conn, $uid)['lignes'][0]['quantite'] === PANIER_QTE_MAX, "8 + 5 plafonne à " . PANIER_QTE_MAX);
panier_retirer($conn, $uid, 17);
verifier(panier_ajouter($conn, $uid, 3) === false, "un produit épuisé (Aqua 2, stock 0) est refusé");
verifier(panier_nombre($conn, $uid) === 0, "et il n'entre pas dans le panier");

echo "Livraison offerte, économies" . PHP_EOL;
// Produits de test : 49 999 FCFA (ancien prix 60 000) et 93 500 FCFA.
$conn->query("DELETE FROM products WHERE product_id IN (9101, 9102)");
$conn->query("INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_stock) VALUES
  (9101, 990, 16, 'Test 49 999', 49999, 60000, '', 'x.svg', '', 5), (9102, 990, 16, 'Test 93 500', 93500, NULL, '', 'x.svg', '', 5)");
panier_ajouter($conn, $uid, 9101);
$p = panier_contenu($conn, $uid);
verifier($p['sous_total'] === 49999 && $p['livraison_offerte'] === false, "un panier de 49 999 FCFA n'a pas la livraison offerte");
verifier($p['reste_pour_livraison_offerte'] === 1, "il manque 1 FCFA pour la livraison offerte");
verifier($p['economies'] === 10001, "économies : 60 000 − 49 999 = 10 001");
panier_modifier($conn, $uid, 9101, 2);
$p = panier_contenu($conn, $uid);
verifier($p['livraison_offerte'] === true && $p['reste_pour_livraison_offerte'] === 0, "à 99 998 FCFA la livraison est offerte");
verifier($p['economies'] === 20002, "les économies suivent la quantité");
panier_retirer($conn, $uid, 9101);

echo "Codes promo" . PHP_EOL;
$conn->query("DELETE FROM codes_promo WHERE code LIKE 'TEST%'");
$conn->query("INSERT INTO codes_promo (code, type, valeur, minimum, debut, fin, actif) VALUES
  ('TEST10', 'pourcent', 10, 0, NULL, NULL, 1),
  ('TESTVIEUX', 'pourcent', 10, 0, '2020-01-01', '2020-12-31', 1),
  ('TESTMIN', 'montant', 5000, 100000, NULL, NULL, 1),
  ('TESTGROS', 'montant', 500000, 0, NULL, NULL, 1),
  ('TESTOFF', 'pourcent', 50, 0, NULL, NULL, 0),
  ('TESTFUTUR', 'pourcent', 10, 0, DATE_ADD(NOW(), INTERVAL 5 DAY), NULL, 1)");
panier_ajouter($conn, $uid, 9102);
$r = panier_appliquer_code($conn, $uid, ' test10 ');
verifier($r['ok'] === true && $r['code'] === 'TEST10', "un code valide est accepté (majuscules, espaces retirés)");
$p = panier_contenu($conn, $uid, 'TEST10');
verifier($p['remise_code'] === 9350 && $p['total'] === 84150, "10 % sur 93 500 → remise de 9 350, total 84 150");
verifier($p['code'] === 'TEST10', "le panier indique le code appliqué");
verifier(panier_appliquer_code($conn, $uid, 'NIMPORTEQUOI')['message'] === 'Code inconnu', "« Code inconnu » pour un code qui n'existe pas");
verifier(panier_appliquer_code($conn, $uid, 'TESTOFF')['message'] === 'Code inconnu', "un code désactivé est inconnu");
verifier(panier_appliquer_code($conn, $uid, 'TESTFUTUR')['ok'] === false, "un code pas encore commencé est refusé");
verifier(panier_appliquer_code($conn, $uid, 'TESTVIEUX')['message'] === 'Ce code a expiré', "« Ce code a expiré »");
verifier(panier_appliquer_code($conn, $uid, 'TESTMIN')['message'] === "Ce code demande un panier d'au moins 100 000 FCFA", "le minimum d'achat est annoncé");
$p = panier_contenu($conn, $uid, 'TESTGROS');
verifier($p['remise_code'] === 93500 && $p['total'] === 0, "une remise plus grande que le panier ne descend jamais sous 0");
$p = panier_contenu($conn, $uid, 'TESTVIEUX');
verifier($p['remise_code'] === 0 && $p['code'] === null, "un code devenu invalide est ignoré au calcul");
$p = panier_contenu($conn, $uid, 'TESTMIN');
verifier($p['remise_code'] === 0, "un code dont le minimum n'est plus atteint ne s'applique pas");
verifier(panier_contenu($conn, $uid, 'TEST10')['livraison_offerte'] === true, "84 150 après remise : livraison offerte");
panier_retirer($conn, $uid, 9102);
$conn->query("DELETE FROM codes_promo WHERE code LIKE 'TEST%'");
$conn->query("DELETE FROM products WHERE product_id IN (9101, 9102)");

nettoyer_client_test($conn, $email);
bilan();
