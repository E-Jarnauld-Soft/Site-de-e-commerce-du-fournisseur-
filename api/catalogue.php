<?php
// API JSON du catalogue, utilisée par la page d'accueil (assets/js/luxe.js).
//   GET api/catalogue.php?action=produits&page=1&cat=1&brand=3&q=nike&sort=price_asc
//   GET api/catalogue.php?action=produit&id=3
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/catalogue.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$action = $_GET['action'] ?? '';

if ($action === 'produits') {
    echo json_encode(catalogue_produits($conn, [
        'page'  => $_GET['page'] ?? 1,
        'cat'   => $_GET['cat'] ?? null,
        'brand' => $_GET['brand'] ?? null,
        'q'     => mb_substr($_GET['q'] ?? '', 0, 80),
        'sort'  => $_GET['sort'] ?? '',
    ]), JSON_UNESCAPED_UNICODE);
    exit;
}

// Tout le catalogue (28 appareils) et l'ordre des meilleures ventes, en un seul échange.
if ($action === 'accueil') {
    echo json_encode([
        'produits' => catalogue_tous($conn),
        'ventes'   => array_column(catalogue_meilleures_ventes($conn, 4), 'id'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Arbre des rayons et sous-rayons (menu « Tout le catalogue »).
if ($action === 'rayons') {
    echo json_encode(catalogue_rayons($conn), JSON_UNESCAPED_UNICODE);
    exit;
}

// Liste filtrée d'une catégorie (page categorie.php).
//   ?c=<slug>&q=&marque[]=&etat[]=&attr[Mémoire][]=&prix_min=&prix_max=&dispo=1&tri=&page=&par_page=
if ($action === 'liste') {
    $categorie = null;
    if (($_GET['c'] ?? '') !== '') {
        $categorie = catalogue_categorie_par_slug($conn, mb_substr((string) $_GET['c'], 0, 80));
        if ($categorie === null) {
            http_response_code(404);
            echo json_encode(['erreur' => 'Catégorie introuvable'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    $tableau = fn($cle) => is_array($_GET[$cle] ?? null) ? $_GET[$cle] : [];
    $resultat = catalogue_filtrer($conn, [
        'ids'       => $categorie['ids'] ?? [],
        'q'         => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
        'marques'   => $tableau('marque'),
        'etats'     => $tableau('etat'),
        'attributs' => $tableau('attr'),
        'prix_min'  => $_GET['prix_min'] ?? null,
        'prix_max'  => $_GET['prix_max'] ?? null,
        'dispo'     => ($_GET['dispo'] ?? '') === '1',
        'tri'       => is_string($_GET['tri'] ?? null) ? $_GET['tri'] : '',
        'page'      => is_numeric($_GET['page'] ?? null) ? $_GET['page'] : 1,
        'par_page'  => is_numeric($_GET['par_page'] ?? null) ? $_GET['par_page'] : 40,
    ]);
    echo json_encode(['categorie' => $categorie] + $resultat, JSON_UNESCAPED_UNICODE);
    exit;
}

// Fiche complète (page produit.php) : photos, caractéristiques, avis, produits liés, lien WhatsApp.
if ($action === 'fiche') {
    require_once __DIR__ . '/../includes/config.php';
    $fiche = is_numeric($_GET['id'] ?? null) ? catalogue_fiche($conn, (int) $_GET['id']) : null;
    if ($fiche === null) {
        http_response_code(404);
        echo json_encode(['erreur' => 'Produit introuvable'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $adresse = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/produit.php?id=' . $fiche['id'];
    echo json_encode($fiche + [
        'lies'     => catalogue_lies($conn, $fiche['id']),
        'whatsapp' => volta_lien_whatsapp($fiche, $adresse),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'produit') {
    $produit = catalogue_produit($conn, $_GET['id'] ?? 0);
    if ($produit === null) {
        http_response_code(404);
        echo json_encode(['erreur' => 'Produit introuvable'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode($produit, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['erreur' => 'Action inconnue'], JSON_UNESCAPED_UNICODE);
