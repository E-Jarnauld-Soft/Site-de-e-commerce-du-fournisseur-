<?php
// API du panier (JSON) — réservée aux clients connectés.
//   GET  api/panier.php                       → contenu du panier
//   POST api/panier.php?action=ajouter        {id, quantite?}  (1 par défaut)
//   POST api/panier.php?action=modifier       {id, quantite}
//   POST api/panier.php?action=retirer        {id}
//   POST api/panier.php?action=commander      → {reference, total}
// Les POST exigent l'en-tête X-CSRF.  Le prix n'est JAMAIS lu depuis la requête.
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/json.php';
require __DIR__ . '/../includes/panier.php';

$client = client_connecte();
if ($client === null) repondre(['erreur' => 'Connectez-vous pour utiliser le panier.', 'connexion' => true], 401);
$uid = $client['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') repondre(panier_contenu($conn, $uid));

exiger_post_csrf();
$action = $_GET['action'] ?? '';
$d = corps_json();
$id = (int) ($d['id'] ?? 0);

switch ($action) {
    case 'ajouter':
        if (!panier_ajouter($conn, $uid, $id, $d['quantite'] ?? 1)) {
            $produit = catalogue_produit($conn, $id);
            if ($produit === null) repondre(['erreur' => 'Produit introuvable.'], 404);
            repondre(['erreur' => 'Ce produit est épuisé pour le moment.'], 409);
        }
        break;
    case 'modifier':
        panier_modifier($conn, $uid, $id, $d['quantite'] ?? 1);
        break;
    case 'retirer':
        panier_retirer($conn, $uid, $id);
        break;
    case 'commander':
        $commande = panier_commander($conn, $uid);
        if ($commande === null) repondre(['erreur' => 'Votre panier est vide.'], 422);
        repondre(['ok' => true, 'total_texte' => prix_fcfa($commande['total'])] + $commande);
    default:
        repondre(['erreur' => 'Action inconnue.'], 400);
}
repondre(panier_contenu($conn, $uid));
