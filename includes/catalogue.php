<?php
// Couche « catalogue » : toutes les lectures de produits passent par ici,
// avec des requêtes préparées (aucune valeur du navigateur n'est collée dans le SQL).

const CATALOGUE_PAR_PAGE = 9;

function prix_fcfa($montant) {
    // Milliers séparés par une espace, comme en français : 25 000 FCFA.
    return number_format((int) $montant, 0, ',', ' ') . ' FCFA';
}

function catalogue_categories($conn) {
    $res = mysqli_query($conn, "SELECT cat_id, cat_title FROM categories ORDER BY cat_id");
    $liste = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $liste[] = [
            'id'  => (int) $row['cat_id'],
            'nom' => $row['cat_title'],
        ];
    }
    return $liste;
}

/** Toutes les catégories avec leur nombre de produits, en une requête. */
function catalogue_categories_brutes($conn) {
    $res = mysqli_query($conn, "SELECT c.cat_id, c.cat_title, c.parent_id, c.slug, c.icone, c.ordre, COUNT(p.product_id) AS nb
            FROM categories c LEFT JOIN products p ON p.product_cat = c.cat_id
            GROUP BY c.cat_id ORDER BY c.ordre, c.cat_title");
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

/** Arbre des rayons (catégories sans parent) et de leurs sous-rayons, sur deux niveaux. */
function catalogue_rayons($conn) {
    $toutes = catalogue_categories_brutes($conn);
    $rayons = [];
    foreach ($toutes as $c) {
        if ($c['parent_id'] === null) {
            $rayons[(int) $c['cat_id']] = ['id' => (int) $c['cat_id'], 'nom' => $c['cat_title'], 'slug' => $c['slug'], 'icone' => $c['icone'], 'enfants' => []];
        }
    }
    foreach ($toutes as $c) {
        $parent = $c['parent_id'] === null ? null : (int) $c['parent_id'];
        if ($parent !== null && isset($rayons[$parent])) {
            $rayons[$parent]['enfants'][] = ['id' => (int) $c['cat_id'], 'nom' => $c['cat_title'], 'slug' => $c['slug'], 'nb' => (int) $c['nb']];
        }
    }
    return array_values($rayons);
}

/**
 * Catégorie désignée par son adresse (slug), avec son rayon parent et
 * `ids` : elle-même et ses sous-rayons, pour filtrer les produits.
 */
function catalogue_categorie_par_slug($conn, $slug) {
    $toutes = catalogue_categories_brutes($conn);
    foreach ($toutes as $c) {
        if ($c['slug'] !== (string) $slug) continue;
        $id = (int) $c['cat_id'];
        $categorie = ['id' => $id, 'nom' => $c['cat_title'], 'slug' => $c['slug'], 'parent' => null, 'ids' => [$id]];
        foreach ($toutes as $autre) {
            if ($c['parent_id'] !== null && (int) $autre['cat_id'] === (int) $c['parent_id']) {
                $categorie['parent'] = ['id' => (int) $autre['cat_id'], 'nom' => $autre['cat_title'], 'slug' => $autre['slug']];
            }
            if ($autre['parent_id'] !== null && (int) $autre['parent_id'] === $id) {
                $categorie['ids'][] = (int) $autre['cat_id'];
            }
        }
        return $categorie;
    }
    return null;
}

function catalogue_marques($conn) {
    $res = mysqli_query($conn, "SELECT brand_id, brand_title FROM brands ORDER BY brand_title");
    $liste = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $liste[] = ['id' => (int) $row['brand_id'], 'nom' => $row['brand_title']];
    }
    return $liste;
}

function catalogue_formater($row) {
    return [
        'id'          => (int) $row['product_id'],
        'titre'       => $row['product_title'],
        'prix'        => (int) $row['product_price'],
        'prix_texte'  => prix_fcfa($row['product_price']),
        'image'       => 'assets/prod_images/' . $row['product_image'],
        'categorie'   => $row['cat_title'],
        'marque'      => $row['brand_title'],
        'description' => $row['product_desc'],
        'etat'        => $row['product_condition'] ?? 'neuf',
        'mots'        => $row['product_keywords'] ?? '',
    ];
}

// $filtres : page, cat, brand, q, sort (price_asc | price_desc | pop)
function catalogue_produits($conn, array $filtres) {
    $where = [];
    $types = '';
    $params = [];

    if (!empty($filtres['cat'])) {
        $where[] = 'p.product_cat = ?';
        $types .= 'i';
        $params[] = (int) $filtres['cat'];
    }
    if (!empty($filtres['brand'])) {
        $where[] = 'p.product_brand = ?';
        $types .= 'i';
        $params[] = (int) $filtres['brand'];
    }
    if (isset($filtres['q']) && trim($filtres['q']) !== '') {
        $where[] = '(p.product_keywords LIKE ? OR p.product_title LIKE ?)';
        $types .= 'ss';
        $motif = '%' . trim($filtres['q']) . '%';
        $params[] = $motif;
        $params[] = $motif;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $ordres = [
        'price_asc'  => 'p.product_price ASC, p.product_id ASC',
        'price_desc' => 'p.product_price DESC, p.product_id ASC',
        'pop'        => 'RAND()',
    ];
    $ordre = $ordres[$filtres['sort'] ?? ''] ?? 'p.product_id ASC';

    // Nombre total (pour la pagination)
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM products p $sqlWhere");
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $total = (int) mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

    $pages = max(1, (int) ceil($total / CATALOGUE_PAR_PAGE));
    $page = min(max(1, (int) ($filtres['page'] ?? 1)), $pages);
    $debut = ($page - 1) * CATALOGUE_PAR_PAGE;

    $sql = "SELECT p.*, c.cat_title, b.brand_title
            FROM products p
            LEFT JOIN categories c ON c.cat_id = p.product_cat
            LEFT JOIN brands b ON b.brand_id = p.product_brand
            $sqlWhere ORDER BY $ordre LIMIT ?, ?";
    $stmt = mysqli_prepare($conn, $sql);
    $typesPage = $types . 'ii';
    $paramsPage = array_merge($params, [$debut, CATALOGUE_PAR_PAGE]);
    mysqli_stmt_bind_param($stmt, $typesPage, ...$paramsPage);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $items = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = catalogue_formater($row);
    }
    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function catalogue_produit($conn, $id) {
    $stmt = mysqli_prepare($conn, "SELECT p.*, c.cat_title, b.brand_title
            FROM products p
            LEFT JOIN categories c ON c.cat_id = p.product_cat
            LEFT JOIN brands b ON b.brand_id = p.product_brand
            WHERE p.product_id = ?");
    $id = (int) $id;
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row ? catalogue_formater($row) : null;
}

// Tous les produits, pour le mur 3D du hero (ordre fixe).
function catalogue_tous($conn) {
    $res = mysqli_query($conn, "SELECT p.*, c.cat_title, b.brand_title
            FROM products p
            LEFT JOIN categories c ON c.cat_id = p.product_cat
            LEFT JOIN brands b ON b.brand_id = p.product_brand
            ORDER BY p.product_id");
    $items = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = catalogue_formater($row);
    }
    return $items;
}

// Les produits les plus commandés d'abord (somme des quantités confirmées) ;
// ceux qui n'ont jamais été vendus complètent la liste, du plus récent au plus ancien.
function catalogue_meilleures_ventes($conn, $nombre = 4) {
    $nombre = max(1, min((int) $nombre, 100));
    $stmt = mysqli_prepare($conn, "SELECT p.*, c.cat_title, b.brand_title, COALESCE(v.vendus, 0) AS vendus
            FROM products p
            LEFT JOIN categories c ON c.cat_id = p.product_cat
            LEFT JOIN brands b ON b.brand_id = p.product_brand
            LEFT JOIN (SELECT pid, SUM(p_qty) AS vendus FROM customer_order GROUP BY pid) v ON v.pid = p.product_id
            ORDER BY vendus DESC, p.product_id DESC
            LIMIT ?");
    mysqli_stmt_bind_param($stmt, 'i', $nombre);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = catalogue_formater($row);
    }
    return $items;
}
