<?php
// API de la commande (JSON) — réservée aux clients connectés.
//   GET  api/commande.php?action=calculer&mode_livraison=&zone_id=&relais_id=&mode_paiement=  → montants + erreurs
//   POST api/commande.php?action=passer  {nom, telephone, repere, mode_livraison, zone_id, relais_id, mode_paiement}
//        → {ok, reference, total, prepaiement, url}  ou  422 {erreurs}
// Aucun montant n'est lu depuis la requête ; le code promo vient de la session.
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/json.php';
require __DIR__ . '/../includes/commande.php';

$client = client_connecte();
if ($client === null) repondre(['erreur' => 'Connectez-vous pour commander.', 'connexion' => true], 401);
$uid = $client['id'];
$action = $_GET['action'] ?? '';

/** Choix du client, réduits aux seules clés utiles (jamais de montant). */
function choix_commande(array $source) {
    $texte = fn($cle, $max) => is_scalar($source[$cle] ?? null) ? mb_substr((string) $source[$cle], 0, $max) : '';
    return [
        'mode_livraison' => $texte('mode_livraison', 20),
        'zone_id'        => (int) ($source['zone_id'] ?? 0),
        'relais_id'      => (int) ($source['relais_id'] ?? 0),
        'mode_paiement'  => $texte('mode_paiement', 20),
        'nom'            => $texte('nom', 120),
        'telephone'      => $texte('telephone', 30),
        'repere'         => $texte('repere', 200),
        'code'           => $_SESSION['code_promo'] ?? null,
    ];
}

if ($action === 'calculer' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $c = commande_textes(commande_calculer($conn, $uid, choix_commande($_GET)));
    $c['nombre'] = $c['panier']['nombre'];
    unset($c['panier']);
    repondre($c);
}

if ($action === 'passer') {
    exiger_post_csrf();
    $r = commande_passer($conn, $uid, choix_commande(corps_json()));
    if (!$r['ok']) repondre(['erreurs' => $r['erreurs']], 422);
    unset($_SESSION['code_promo']);
    repondre($r + ['url' => 'confirmation.php?ref=' . rawurlencode($r['reference'])]);
}

repondre(['erreur' => 'Action inconnue.'], 400);
