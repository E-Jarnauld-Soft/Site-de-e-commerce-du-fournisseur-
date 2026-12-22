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

nettoyer_client_test($conn, $email);
bilan();
