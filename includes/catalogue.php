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
        'categorie_id' => (int) $row['product_cat'],
        'marque'      => $row['brand_title'],
        'description' => $row['product_desc'],
        'etat'        => $row['product_condition'] ?? 'neuf',
        'mots'        => $row['product_keywords'] ?? '',
    ] + catalogue_remise($row);
}

/** Ancien prix, remise en % et disponibilité (colonnes ajoutées par la migration 004). */
function catalogue_remise($row) {
    $prix = (int) $row['product_price'];
    $ancien = isset($row['product_old_price']) ? (int) $row['product_old_price'] : 0;
    $remise = $ancien > $prix;
    return [
        'ancien_prix'       => $remise ? $ancien : null,
        'ancien_prix_texte' => $remise ? prix_fcfa($ancien) : null,
        'remise_pct'        => $remise ? (int) round((1 - $prix / $ancien) * 100) : null,
        'en_stock'          => (int) ($row['product_stock'] ?? 1) > 0,
    ];
}

// ─── Liste filtrée (page catégorie) ────────────────────────────────
const CATALOGUE_ETATS = ['neuf', 'reconditionne', 'occasion'];
const CATALOGUE_PAR_PAGE_CHOIX = [40, 80, 100];
const CATALOGUE_TRIS = [
    'ventes'    => 'vendus DESC, p.product_id DESC',
    'prix_asc'  => 'p.product_price ASC, p.product_id ASC',
    'prix_desc' => 'p.product_price DESC, p.product_id ASC',
    'recent'    => 'p.product_created_at DESC, p.product_id DESC',
    'nom'       => 'p.product_title ASC, p.product_id ASC',
];

/** Filtres lus sans confiance : tout ce qui est illisible est écarté ou ramené à une valeur sûre. */
function catalogue_filtres_propres(array $f) {
    $entiers = fn($v) => array_values(array_unique(array_filter(array_map('intval', (array) $v), fn($n) => $n > 0)));
    $nombre = fn($v) => (is_numeric($v) && (int) $v >= 0) ? (int) $v : null;
    $attributs = [];
    foreach ((array) ($f['attributs'] ?? []) as $nom => $valeurs) {
        $valeurs = array_values(array_filter(array_map(fn($v) => mb_substr((string) $v, 0, 80), (array) $valeurs), 'strlen'));
        if ($valeurs && is_string($nom) && $nom !== '') $attributs[mb_substr($nom, 0, 40)] = $valeurs;
    }
    $par_page = (int) ($f['par_page'] ?? 40);
    return [
        'ids'       => $entiers($f['ids'] ?? []),
        'q'         => trim(mb_substr((string) ($f['q'] ?? ''), 0, 80)),
        'marques'   => $entiers($f['marques'] ?? []),
        'etats'     => array_values(array_intersect(CATALOGUE_ETATS, (array) ($f['etats'] ?? []))),
        'attributs' => $attributs,
        'prix_min'  => $nombre($f['prix_min'] ?? null),
        'prix_max'  => $nombre($f['prix_max'] ?? null),
        'dispo'     => !empty($f['dispo']),
        'tri'       => isset(CATALOGUE_TRIS[$f['tri'] ?? '']) ? $f['tri'] : 'ventes',
        'page'      => max(1, (int) ($f['page'] ?? 1)),
        'par_page'  => in_array($par_page, CATALOGUE_PAR_PAGE_CHOIX, true) ? $par_page : 40,
    ];
}

/**
 * WHERE préparé pour des filtres propres. $sauf écarte un groupe pour compter
 * ses propres cases : 'marques', 'etats', 'prix', 'attributs' (tous) ou 'attr:<nom>'.
 * @return array{0: string, 1: string, 2: array}
 */
function catalogue_where(array $f, $sauf = null) {
    $where = []; $types = ''; $params = [];
    $dans = function ($colonne, array $valeurs, $type) use (&$where, &$types, &$params) {
        $where[] = "$colonne IN (" . implode(',', array_fill(0, count($valeurs), '?')) . ')';
        $types .= str_repeat($type, count($valeurs));
        array_push($params, ...$valeurs);
    };
    if ($f['ids']) $dans('p.product_cat', $f['ids'], 'i');
    if ($f['q'] !== '') {
        $where[] = '(p.product_keywords LIKE ? OR p.product_title LIKE ?)';
        $types .= 'ss';
        $params[] = '%' . $f['q'] . '%';
        $params[] = '%' . $f['q'] . '%';
    }
    if ($f['marques'] && $sauf !== 'marques') $dans('p.product_brand', $f['marques'], 'i');
    if ($f['etats'] && $sauf !== 'etats') $dans('p.product_condition', $f['etats'], 's');
    if ($sauf !== 'attributs') {
        foreach ($f['attributs'] as $nom => $valeurs) {
            if ($sauf === "attr:$nom") continue;
            $where[] = 'EXISTS (SELECT 1 FROM product_attributes a WHERE a.product_id = p.product_id AND a.nom = ? AND a.valeur IN ('
                . implode(',', array_fill(0, count($valeurs), '?')) . '))';
            $types .= 's' . str_repeat('s', count($valeurs));
            array_push($params, $nom, ...$valeurs);
        }
    }
    if ($sauf !== 'prix') {
        if ($f['prix_min'] !== null) { $where[] = 'p.product_price >= ?'; $types .= 'i'; $params[] = $f['prix_min']; }
        if ($f['prix_max'] !== null) { $where[] = 'p.product_price <= ?'; $types .= 'i'; $params[] = $f['prix_max']; }
    }
    if ($f['dispo']) $where[] = 'p.product_stock > 0';
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $types, $params];
}

function catalogue_requete($conn, $sql, $types, array $params) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

/**
 * Produits filtrés, triés et paginés, avec les compteurs de chaque filtre.
 * Deux cases d'un même groupe s'additionnent (OU), deux groupes se restreignent (ET) ;
 * les compteurs d'un groupe ignorent ses propres cases.
 */
function catalogue_filtrer($conn, array $filtres) {
    $f = catalogue_filtres_propres($filtres);

    [$w, $t, $p] = catalogue_where($f);
    $total = (int) catalogue_requete($conn, "SELECT COUNT(*) AS n FROM products p $w", $t, $p)[0]['n'];
    $pages = max(1, (int) ceil($total / $f['par_page']));
    $page = min($f['page'], $pages);

    $ordre = CATALOGUE_TRIS[$f['tri']];
    $lignes = catalogue_requete($conn, "SELECT p.*, c.cat_title, b.brand_title, COALESCE(v.vendus, 0) AS vendus
            FROM products p
            LEFT JOIN categories c ON c.cat_id = p.product_cat
            LEFT JOIN brands b ON b.brand_id = p.product_brand
            LEFT JOIN (SELECT l.product_id AS pid, SUM(l.quantite) AS vendus FROM commande_lignes l JOIN commandes cv ON cv.id = l.commande_id WHERE cv.statut <> 'annulee' GROUP BY l.product_id) v ON v.pid = p.product_id
            $w ORDER BY $ordre LIMIT ?, ?", $t . 'ii', array_merge($p, [($page - 1) * $f['par_page'], $f['par_page']]));

    [$w, $t, $p] = catalogue_where($f, 'marques');
    $marques = array_map(fn($r) => ['id' => (int) $r['brand_id'], 'nom' => $r['brand_title'], 'nb' => (int) $r['nb']],
        catalogue_requete($conn, "SELECT b.brand_id, b.brand_title, COUNT(*) AS nb FROM products p JOIN brands b ON b.brand_id = p.product_brand $w GROUP BY b.brand_id ORDER BY b.brand_title", $t, $p));

    [$w, $t, $p] = catalogue_where($f, 'etats');
    $etats = array_map(fn($r) => ['valeur' => $r['product_condition'], 'nb' => (int) $r['nb']],
        catalogue_requete($conn, "SELECT p.product_condition, COUNT(*) AS nb FROM products p $w GROUP BY p.product_condition ORDER BY p.product_condition", $t, $p));

    [$w, $t, $p] = catalogue_where($f, 'attributs');
    $noms = array_column(catalogue_requete($conn, "SELECT DISTINCT a.nom FROM products p JOIN product_attributes a ON a.product_id = p.product_id $w ORDER BY a.nom", $t, $p), 'nom');
    $attributs = [];
    foreach ($noms as $nom) {
        [$w, $t, $p] = catalogue_where($f, "attr:$nom");
        $w = ($w === '' ? 'WHERE ' : "$w AND ") . 'a.nom = ?';
        $attributs[$nom] = array_map(fn($r) => ['valeur' => $r['valeur'], 'nb' => (int) $r['nb']],
            catalogue_requete($conn, "SELECT a.valeur, COUNT(DISTINCT p.product_id) AS nb FROM products p JOIN product_attributes a ON a.product_id = p.product_id $w GROUP BY a.valeur ORDER BY a.valeur", $t . 's', array_merge($p, [$nom])));
    }

    [$w, $t, $p] = catalogue_where($f, 'prix');
    $bornes = catalogue_requete($conn, "SELECT COALESCE(MIN(p.product_price), 0) AS min, COALESCE(MAX(p.product_price), 0) AS max FROM products p $w", $t, $p)[0];

    return [
        'items'    => array_map('catalogue_formater', $lignes),
        'total'    => $total,
        'page'     => $page,
        'pages'    => $pages,
        'par_page' => $f['par_page'],
        'facettes' => [
            'marques'   => $marques,
            'etats'     => $etats,
            'attributs' => $attributs,
            'prix'      => ['min' => (int) $bornes['min'], 'max' => (int) $bornes['max']],
        ],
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

// ─── Fiche produit ─────────────────────────────────────────────────
const CATALOGUE_SEUIL_3X = 50000;

/** Montant d'une échéance du paiement en 3 fois (arrondi au franc supérieur), ou null sous 50 000 FCFA. */
function catalogue_echeance_3x($prix) {
    $prix = (int) $prix;
    return $prix >= CATALOGUE_SEUIL_3X ? (int) ceil($prix / 3) : null;
}

/**
 * Produit complet pour sa fiche : images (la principale d'abord), caractéristiques,
 * avis, note moyenne (1 décimale, null sans avis) et échéance du paiement en 3 fois.
 */
function catalogue_fiche($conn, $id) {
    $produit = catalogue_produit($conn, $id);
    if ($produit === null) return null;
    $id = $produit['id'];

    $images = [$produit['image']];
    foreach (catalogue_requete($conn, 'SELECT chemin FROM product_images WHERE product_id = ? ORDER BY ordre, id', 'i', [$id]) as $r) {
        $images[] = 'assets/prod_images/' . $r['chemin'];
    }
    $attributs = array_map(fn($r) => ['nom' => $r['nom'], 'valeur' => $r['valeur']],
        catalogue_requete($conn, 'SELECT nom, valeur FROM product_attributes WHERE product_id = ? ORDER BY nom, valeur', 'i', [$id]));
    $avis = array_map(fn($r) => [
            'note'   => (int) $r['note'],
            'texte'  => $r['texte'],
            'auteur' => $r['first_name'] !== null ? $r['first_name'] . ' ' . mb_substr((string) $r['last_name'], 0, 1) . '.' : 'Client JU TECH',
            'date'   => substr($r['cree_le'], 0, 10),
        ],
        catalogue_requete($conn, 'SELECT a.note, a.texte, a.cree_le, u.first_name, u.last_name FROM avis a LEFT JOIN user_info u ON u.user_id = a.user_id WHERE a.product_id = ? ORDER BY a.cree_le DESC, a.id DESC', 'i', [$id]));
    $nb = count($avis);

    return $produit + [
        'images'       => $images,
        'attributs'    => $attributs,
        'avis'         => $avis,
        'nb_avis'      => $nb,
        'note_moyenne' => $nb ? round(array_sum(array_column($avis, 'note')) / $nb, 1) : null,
        'echeance_3x'  => catalogue_echeance_3x($produit['prix']),
    ];
}

/** Produits à proposer sous la fiche : même sous-rayon d'abord, puis même rayon ; jamais le produit lui-même. */
function catalogue_lies($conn, $id, $n = 5) {
    $id = (int) $id;
    $n = max(1, min(40, (int) $n));
    $lignes = catalogue_requete($conn, "SELECT p.*, c.cat_title, b.brand_title
            FROM products p
            JOIN products moi ON moi.product_id = ?
            JOIN categories c ON c.cat_id = p.product_cat
            JOIN categories cm ON cm.cat_id = moi.product_cat
            LEFT JOIN brands b ON b.brand_id = p.product_brand
            WHERE p.product_id <> moi.product_id
              AND (p.product_cat = moi.product_cat OR c.parent_id = COALESCE(cm.parent_id, cm.cat_id))
            ORDER BY (p.product_cat = moi.product_cat) DESC, p.product_stock > 0 DESC, ABS(p.product_price - moi.product_price), p.product_id
            LIMIT ?", 'ii', [$id, $n]);
    return array_map('catalogue_formater', $lignes);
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
            LEFT JOIN (SELECT l.product_id AS pid, SUM(l.quantite) AS vendus FROM commande_lignes l JOIN commandes cv ON cv.id = l.commande_id WHERE cv.statut <> 'annulee' GROUP BY l.product_id) v ON v.pid = p.product_id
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
