<?php
// API du panier (JSON) — réservée aux clients connectés.
//   GET  api/panier.php                       → contenu du panier
//   POST api/panier.php?action=ajouter        {id, quantite?}  (1 par défaut)
//   POST api/panier.php?action=modifier       {id, quantite}
//   POST api/panier.php?action=retirer        {id}
//   POST api/panier.php?action=code           {code}  → panier, ou 422 {erreur, panier}
//   POST api/panier.php?action=retirer_code
// Le code promo est gardé en session ($_SESSION['code_promo']) et revalidé à chaque calcul.
//   POST api/panier.php?action=commander      → {reference, total}
// Les POST exigent l'en-tête X-CSRF.  Le prix n'est JAMAIS lu depuis la requête.
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/json.php';
require __DIR__ . '/../includes/panier.php';

$client = client_connecte();
if ($client === null) repondre(['erreur' => 'Connectez-vous pour utiliser le panier.', 'connexion' => true], 401);
$uid = $client['id'];

$contenu = fn() => panier_contenu($conn, $uid, $_SESSION['code_promo'] ?? null);
if ($_SERVER['REQUEST_METHOD'] === 'GET') repondre($contenu());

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
        // Pour le volet « Ajouté au panier » : la ligne ajoutée et 2 produits pour compléter.
        $panier = $contenu();
        $ajoute = array_values(array_filter($panier['lignes'], fn($l) => $l['id'] === $id))[0] ?? null;
        $suggestions = array_slice(array_values(array_filter(catalogue_lies($conn, $id, 10), fn($p) => $p['en_stock'])), 0, 2);
        repondre($panier + ['ajoute' => $ajoute, 'suggestions' => $suggestions]);
    case 'modifier':
        panier_modifier($conn, $uid, $id, $d['quantite'] ?? 1);
        break;
    case 'retirer':
        panier_retirer($conn, $uid, $id);
        break;
    case 'code':
        $r = panier_appliquer_code($conn, $uid, $d['code'] ?? '');
        if (!$r['ok']) repondre(['erreur' => $r['message'], 'panier' => $contenu()], 422);
        $_SESSION['code_promo'] = $r['code'];
        repondre($contenu() + ['message' => $r['message']]);
    case 'retirer_code':
        unset($_SESSION['code_promo']);
        break;
    case 'commander':
        $commande = panier_commander($conn, $uid);
        if ($commande === null) repondre(['erreur' => 'Votre panier est vide.'], 422);
        repondre(['ok' => true, 'total_texte' => prix_fcfa($commande['total'])] + $commande);
    default:
        repondre(['erreur' => 'Action inconnue.'], 400);
}
repondre($contenu());
