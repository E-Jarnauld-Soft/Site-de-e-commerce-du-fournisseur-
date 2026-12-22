<?php
// Données de la page d'accueil : super deals, ronds de catégories, rangées par rayon, marques.
require_once __DIR__ . '/catalogue.php';
require_once __DIR__ . '/config.php';

// Les 12 ronds de la maquette (sous-rayons), dans l'ordre.
const ACCUEIL_CATEGORIES = ['refrigerateurs', 'smartphones', 'tv-image', 'cuisson', 'petit-electromenager', 'ventilation',
    'ordinateurs', 'audio', 'parfums', 'chaussures', 'salon', 'bureau'];

const ACCUEIL_SELECT = "SELECT p.*, c.cat_title, b.brand_title FROM products p
        LEFT JOIN categories c ON c.cat_id = p.product_cat
        LEFT JOIN brands b ON b.brand_id = p.product_brand";

/** Deals en cours (jamais un deal expiré), en stock, la fin la plus proche d'abord. */
function accueil_super_deals($conn, $n = 10) {
    $n = max(1, min((int) $n, 100));
    $lignes = catalogue_requete($conn, ACCUEIL_SELECT . ' WHERE p.product_deal_fin > NOW() AND p.product_stock > 0
            ORDER BY p.product_deal_fin, p.product_id LIMIT ?', 'i', [$n]);
    return array_map(fn($r) => catalogue_formater($r) + [
        'deal_fin'    => $r['product_deal_fin'],
        'deal_fin_ts' => strtotime($r['product_deal_fin']),
    ], $lignes);
}

/** Les 12 ronds : nom, slug et image (une illustration de produit du sous-rayon, si possible). */
function accueil_categories($conn) {
    $ronds = [];
    foreach (ACCUEIL_CATEGORIES as $slug) {
        $cat = catalogue_categorie_par_slug($conn, $slug);
        if (!$cat) continue;
        $place = implode(',', array_fill(0, count($cat['ids']), '?'));
        $img = catalogue_requete($conn, "SELECT product_image FROM products WHERE product_cat IN ($place)
                ORDER BY product_image LIKE 'illustrations/%' DESC, product_id LIMIT 1", str_repeat('i', count($cat['ids'])), $cat['ids']);
        $ronds[] = ['nom' => $cat['nom'], 'slug' => $slug, 'image' => $img ? 'assets/prod_images/' . $img[0]['product_image'] : null];
    }
    return $ronds;
}

/** Une rangée par rayon qui a des produits : ['rayon' => [nom, slug], 'produits' => [...]]. */
function accueil_rangees($conn, $n = 5) {
    $rangees = [];
    foreach (catalogue_rayons($conn) as $r) {
        $cat = catalogue_categorie_par_slug($conn, $r['slug']);
        $produits = array_slice(catalogue_filtrer($conn, ['ids' => $cat['ids'], 'tri' => 'ventes'])['items'], 0, $n);
        if ($produits) $rangees[] = ['rayon' => ['nom' => $r['nom'], 'slug' => $r['slug']], 'produits' => $produits];
    }
    return $rangees;
}

/** Marques présentes au catalogue (sauf « Générique »), les plus fournies d'abord. */
function accueil_marques($conn) {
    $lignes = catalogue_requete($conn, "SELECT b.brand_id, b.brand_title, COUNT(*) AS nb FROM brands b JOIN products p ON p.product_brand = b.brand_id
            WHERE b.brand_title <> 'Générique' GROUP BY b.brand_id, b.brand_title ORDER BY nb DESC, b.brand_title", '', []);
    return array_map(fn($m) => ['id' => (int) $m['brand_id'], 'nom' => $m['brand_title'], 'nb' => (int) $m['nb']], $lignes);
}
