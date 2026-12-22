<?php
// Tests du suivi de commande, de l'administration et des avis (lot 5).  Lancer : php tests/suivi_test.php
require __DIR__ . '/outils.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/commande.php';

$emails = ['test.suivi@volta.test', 'test.suivi2@volta.test'];
$nettoyer = function () use ($conn, $emails) {
    foreach ($emails as $em) nettoyer_client_test($conn, $em);
    $conn->query('DELETE FROM avis WHERE product_id IN (9401, 9402)');
    $conn->query('DELETE FROM cart WHERE p_id IN (9401, 9402)');
    $conn->query('DELETE FROM products WHERE product_id IN (9401, 9402)');
};
$nettoyer();
$conn->query("INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_desc, product_image, product_keywords, product_stock) VALUES
  (9401, 990, 16, 'Test suivi A', 60000, '', 'x.svg', '', 5), (9402, 990, 16, 'Test suivi B', 20000, '', 'x.svg', '', 5)");
$uids = [];
foreach ($emails as $i => $em) {
    auth_inscrire($conn, ['prenom' => 'Eto', 'nom' => 'Test', 'email' => $em, 'mot_de_passe' => 'Secret-2027!',
        'telephone' => '677000000', 'adresse' => 'Akwa', 'ville' => 'Douala']);
    $uids[$i] = auth_verifier_identifiants($conn, $em, 'Secret-2027!')['id'];
}
[$uid, $autre] = $uids;
$zone = (int) $conn->query("SELECT id FROM zones_livraison WHERE quartier = 'Akwa'")->fetch_row()[0];
$choix = ['mode_livraison' => 'domicile', 'zone_id' => $zone, 'mode_paiement' => 'livraison', 'nom' => 'Eto Test', 'telephone' => '677000000'];
$stock = fn($pid) => (int) $conn->query("SELECT product_stock FROM products WHERE product_id = $pid")->fetch_row()[0];
$passer = function ($pid, $qte = 1, $extra = []) use ($conn, $uid, $choix) {
    panier_ajouter($conn, $uid, $pid, $qte);
    $r = commande_passer($conn, $uid, $extra + $choix);
    return commande_par_reference($conn, $uid, $r['reference']);
};

echo "Étapes" . PHP_EOL;
$cmd = $passer(9401);
$etapes = commande_etapes($conn, $cmd['id']);
verifier(count($etapes) === 1 && $etapes[0]['statut'] === 'confirmee' && $etapes[0]['cree_le'] !== '', "une commande passée a une première étape datée « confirmée »");
verifier(commande_changer_statut($conn, $cmd['id'], 'preparee', 'Emballée'), "confirmée → préparée accepté");
verifier(commande_changer_statut($conn, $cmd['id'], 'en_livraison', 'Livreur : Paul'), "préparée → en livraison accepté");
verifier(count(commande_etapes($conn, $cmd['id'])) === 3, "chaque changement ajoute une étape");
verifier(commande_etapes($conn, $cmd['id'])[2]['note'] === 'Livreur : Paul', "avec sa note");
verifier(!commande_changer_statut($conn, $cmd['id'], 'preparee'), "en livraison → préparée est refusé (pas de retour en arrière)");
verifier(!commande_changer_statut($conn, $cmd['id'], 'en_livraison'), "le même statut est refusé");
verifier(!commande_changer_statut($conn, $cmd['id'], 'expediee'), "un statut inconnu est refusé");
verifier(commande_changer_statut($conn, $cmd['id'], 'livree'), "en livraison → livrée accepté");
verifier(!commande_changer_statut($conn, $cmd['id'], 'preparee'), "livrée → préparée est refusé");
verifier(!commande_changer_statut($conn, $cmd['id'], 'annulee'), "une commande livrée ne peut plus être annulée");
verifier(commande_par_reference($conn, $uid, $cmd['reference'])['statut'] === 'livree', "le statut de la commande suit");
verifier(commande_statuts_suivants('livree') === [], "plus aucun statut possible après « livrée »");
verifier(commande_statuts_suivants('preparee') === ['en_livraison', 'livree', 'annulee'], "après « préparée » : en livraison, livrée ou annulée");
verifier(!commande_changer_statut($conn, 999999, 'preparee'), "une commande inconnue est refusée");

echo "Annulation" . PHP_EOL;
$avant = $stock(9402);
$cmd2 = $passer(9402, 2);
verifier($stock(9402) === $avant - 2, "le stock baisse à la commande");
verifier(commande_changer_statut($conn, $cmd2['id'], 'annulee', 'Client injoignable'), "une commande confirmée peut être annulée");
verifier($stock(9402) === $avant, "l'annulation remet le stock");
verifier(!commande_changer_statut($conn, $cmd2['id'], 'confirmee'), "une commande annulée ne repart pas");
verifier($stock(9402) === $avant, "et le stock n'est remis qu'une fois");
$cmd3 = $passer(9402, 1, ['mode_paiement' => 'mobile_money']);
verifier(commande_statuts_suivants('en_attente_paiement')[0] === 'confirmee', "une commande en attente de paiement passe d'abord à « confirmée »");
verifier(commande_changer_statut($conn, $cmd3['id'], 'confirmee', 'Paiement reçu'), "paiement reçu : en attente → confirmée");

echo "Anciennes commandes (reprises par la migration 007)" . PHP_EOL;
$avant = $stock(9402);
$conn->query("INSERT INTO commandes (reference, uid, statut, nom, telephone, mode_livraison, mode_paiement, sous_total, total, stock_preleve) VALUES ('TEST-ANCIENNE', $uid, 'confirmee', 'Eto', '', 'domicile', 'livraison', 20000, 20000, 0)");
$id_ancienne = $conn->insert_id;
$conn->query("INSERT INTO commande_lignes (commande_id, product_id, titre, prix_unitaire, quantite) VALUES ($id_ancienne, 9402, 'Test suivi B', 20000, 3)");
verifier(commande_changer_statut($conn, $id_ancienne, 'annulee'), "une ancienne commande peut être annulée");
verifier($stock(9402) === $avant, "sans remettre un stock qui n'avait jamais été retiré");
verifier((int) $conn->query("SELECT COUNT(*) FROM commandes WHERE reference NOT LIKE 'VLT-%' AND reference NOT LIKE 'JUT-%' AND reference NOT LIKE 'TEST-%' AND stock_preleve = 1")->fetch_row()[0] === 0, "les commandes reprises de l'ancien site sont marquées « stock non prélevé »");

echo "Fuseau horaire" . PHP_EOL;
$ecart = abs((int) $conn->query("SELECT UNIX_TIMESTAMP(NOW())")->fetch_row()[0] - time());
verifier(date_default_timezone_get() === 'Africa/Douala', "PHP est à l'heure de Douala");
verifier($conn->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i')")->fetch_row()[0] === date('Y-m-d H:i') || $ecart <= 60, "MySQL et PHP donnent la même heure locale");

echo "Administration" . PHP_EOL;
verifier(!est_admin($conn, $uid), "un client n'est pas administrateur par défaut");
$conn->query("UPDATE user_info SET est_admin = 1 WHERE user_id = $autre");
verifier(est_admin($conn, $autre), "un compte marqué est_admin = 1 l'est");
verifier(!est_admin($conn, 0) && !est_admin($conn, null), "personne n'est administrateur sans compte");
$refs = array_column(commandes_admin($conn), 'reference');
verifier(in_array($cmd['reference'], $refs, true) && in_array($cmd2['reference'], $refs, true), "l'administration voit les commandes de tous les clients");
$livrees = commandes_admin($conn, 'livree');
verifier($livrees && !array_filter($livrees, fn($c) => $c['statut'] !== 'livree'), "le filtre par statut ne garde que ce statut");

echo "Avis" . PHP_EOL;
verifier(avis_peut_noter($conn, $uid, 9401), "un produit livré peut être noté");
verifier(!avis_peut_noter($conn, $uid, 9402), "un produit annulé ou pas encore livré ne peut pas l'être");
verifier(!avis_peut_noter($conn, $autre, 9401), "un client qui ne l'a pas reçu ne peut pas le noter");
verifier(avis_publier($conn, $uid, 9401, 6, 'Top')['ok'] === false, "une note hors de 1 à 5 est refusée");
verifier(avis_publier($conn, $autre, 9401, 5, 'Top')['ok'] === false, "un avis sans achat livré est refusé");
verifier(avis_publier($conn, $uid, 9401, 3, str_repeat('a', 1001))['ok'] === false, "un texte de plus de 1 000 caractères est refusé");
$r = avis_publier($conn, $uid, 9401, 4, "  Très bon produit,\nlivré vite.  ");
verifier($r['ok'] === true, "l'avis est publié");
$fiche = catalogue_fiche($conn, 9401);
verifier($fiche['nb_avis'] === 1 && $fiche['avis'][0]['note'] === 4 && $fiche['avis'][0]['texte'] === "Très bon produit,\nlivré vite.", "il apparaît sur la fiche, texte nettoyé");
verifier(!avis_peut_noter($conn, $uid, 9401) && avis_publier($conn, $uid, 9401, 5, 'Encore')['ok'] === false, "un seul avis par client et par produit");

$nettoyer();
bilan();
