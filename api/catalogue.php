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
