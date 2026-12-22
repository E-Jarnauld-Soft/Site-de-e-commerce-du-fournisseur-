<?php
// Panier et commandes.
// Règle d'or : le PRIX vient TOUJOURS de la table products, jamais du navigateur
// ni des colonnes price/total_amount de cart (gardées pour compatibilité).
require_once __DIR__ . '/catalogue.php';

const PANIER_QTE_MAX = 10;

function panier_borner_quantite($qte) {
    return max(1, min(PANIER_QTE_MAX, (int) $qte));
}

/** Ajoute $qte pièces (1 à PANIER_QTE_MAX au total) ; refuse un produit inconnu ou épuisé. */
function panier_ajouter($conn, $uid, $pid, $qte = 1) {
    $uid = (int) $uid; $pid = (int) $pid; $qte = panier_borner_quantite($qte);
    $produit = catalogue_produit($conn, $pid);
    if ($produit === null || !$produit['en_stock']) return false;

    $stmt = $conn->prepare('SELECT qty FROM cart WHERE user_id = ? AND p_id = ? LIMIT 1');
    $stmt->bind_param('ii', $uid, $pid);
    $stmt->execute();
    $ligne = $stmt->get_result()->fetch_assoc();
    if ($ligne) return panier_modifier($conn, $uid, $pid, (int) $ligne['qty'] + $qte);

    $titre = $produit['titre'];
    $image = substr($produit['image'], strlen('assets/prod_images/'));
    $prix = $produit['prix'];
    $stmt = $conn->prepare("INSERT INTO cart (p_id, ip_add, user_id, product_title, product_image, qty, price, total_amount) VALUES (?, '', ?, ?, ?, ?, ?, ?)");
    $total = $prix * $qte;
    $stmt->bind_param('iissiii', $pid, $uid, $titre, $image, $qte, $prix, $total);
    return $stmt->execute();
}

function panier_modifier($conn, $uid, $pid, $qte) {
    $uid = (int) $uid; $pid = (int) $pid; $qte = panier_borner_quantite($qte);
    $stmt = $conn->prepare('UPDATE cart c JOIN products p ON p.product_id = c.p_id SET c.qty = ?, c.price = p.product_price, c.total_amount = p.product_price * ? WHERE c.user_id = ? AND c.p_id = ?');
    $stmt->bind_param('iiii', $qte, $qte, $uid, $pid);
    $stmt->execute();
    return $stmt->affected_rows > 0 || panier_contient($conn, $uid, $pid);
}

function panier_contient($conn, $uid, $pid) {
    $stmt = $conn->prepare('SELECT 1 FROM cart WHERE user_id = ? AND p_id = ? LIMIT 1');
    $stmt->bind_param('ii', $uid, $pid);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function panier_retirer($conn, $uid, $pid) {
    $uid = (int) $uid; $pid = (int) $pid;
    $stmt = $conn->prepare('DELETE FROM cart WHERE user_id = ? AND p_id = ?');
    $stmt->bind_param('ii', $uid, $pid);
    $stmt->execute();
    return $stmt->affected_rows > 0;
}

function panier_nombre($conn, $uid) {
    $uid = (int) $uid;
    $stmt = $conn->prepare('SELECT COALESCE(SUM(qty), 0) AS n FROM cart WHERE user_id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_assoc()['n'];
}

const PANIER_SEUIL_LIVRAISON_OFFERTE = 50000;

/**
 * Contenu du panier, prix toujours relus dans products.
 * $code : code promo gardé en session ; il est revalidé ici à chaque calcul.
 * @return array{lignes: array, sous_total: int, economies: int, remise_code: int, code: ?string,
 *               total: int, total_texte: string, nombre: int, livraison_offerte: bool, reste_pour_livraison_offerte: int}
 */
function panier_contenu($conn, $uid, $code = null) {
    $uid = (int) $uid;
    $stmt = $conn->prepare(
        'SELECT p.product_id, p.product_title, p.product_price, p.product_old_price, p.product_image, p.product_stock, c.qty
         FROM cart c JOIN products p ON p.product_id = c.p_id
         WHERE c.user_id = ? ORDER BY c.id'
    );
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $lignes = [];
    $sous_total = 0;
    $economies = 0;
    $nombre = 0;
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $qte = panier_borner_quantite($r['qty']);
        $prix = (int) $r['product_price'];
        $ancien = (int) ($r['product_old_price'] ?? 0) > $prix ? (int) $r['product_old_price'] : null;
        $ligne_total = $prix * $qte;
        $lignes[] = [
            'id' => (int) $r['product_id'],
            'titre' => $r['product_title'],
            'image' => 'assets/prod_images/' . $r['product_image'],
            'prix' => $prix,
            'prix_texte' => prix_fcfa($prix),
            'ancien_total_texte' => $ancien ? prix_fcfa($ancien * $qte) : null,
            'en_stock' => (int) $r['product_stock'] > 0,
            'quantite' => $qte,
            'sous_total' => $ligne_total,
            'sous_total_texte' => prix_fcfa($ligne_total),
        ];
        $sous_total += $ligne_total;
        if ($ancien) $economies += ($ancien - $prix) * $qte;
        $nombre += $qte;
    }

    $promo = $code !== null ? panier_verifier_code($conn, (string) $code, $sous_total) : null;
    $remise = 0;
    if ($promo && $promo['ok']) {
        $remise = $promo['type'] === 'pourcent' ? (int) round($sous_total * $promo['valeur'] / 100) : $promo['valeur'];
        $remise = min($remise, $sous_total);
    }
    $total = max(0, $sous_total - $remise);

    return [
        'lignes' => $lignes,
        'nombre' => $nombre,
        'sous_total' => $sous_total,
        'sous_total_texte' => prix_fcfa($sous_total),
        'economies' => $economies,
        'economies_texte' => prix_fcfa($economies),
        'remise_code' => $remise,
        'remise_code_texte' => prix_fcfa($remise),
        'code' => $remise > 0 ? $promo['code'] : null,
        'total' => $total,
        'total_texte' => prix_fcfa($total),
        'livraison_offerte' => $sous_total > 0 && $total >= PANIER_SEUIL_LIVRAISON_OFFERTE,
        'reste_pour_livraison_offerte' => max(0, PANIER_SEUIL_LIVRAISON_OFFERTE - $total),
        'seuil_livraison_offerte' => PANIER_SEUIL_LIVRAISON_OFFERTE,
    ];
}

/** Normalise un code saisi : majuscules, sans espaces, 30 caractères au plus. */
function panier_normaliser_code($code) {
    return mb_substr(strtoupper(preg_replace('/\s+/', '', (string) $code)), 0, 30);
}

/**
 * Valide un code pour un sous-total donné.
 * @return array{ok: bool, message: string, code: ?string, type?: string, valeur?: int}
 */
function panier_verifier_code($conn, $code, $sous_total) {
    $code = panier_normaliser_code($code);
    $stmt = $conn->prepare('SELECT code, type, valeur, minimum, debut, fin, actif FROM codes_promo WHERE code = ?');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc();
    $maintenant = date('Y-m-d H:i:s');
    if (!$c || !(int) $c['actif'] || ($c['debut'] !== null && $c['debut'] > $maintenant)) {
        return ['ok' => false, 'message' => 'Code inconnu', 'code' => null];
    }
    if ($c['fin'] !== null && $c['fin'] < $maintenant) {
        return ['ok' => false, 'message' => 'Ce code a expiré', 'code' => null];
    }
    if ((int) $sous_total < (int) $c['minimum']) {
        return ['ok' => false, 'message' => "Ce code demande un panier d'au moins " . prix_fcfa($c['minimum']), 'code' => null];
    }
    return ['ok' => true, 'message' => 'Code ' . $c['code'] . ' appliqué', 'code' => $c['code'], 'type' => $c['type'], 'valeur' => (int) $c['valeur']];
}

/** Vérifie un code saisi par le client sur son panier actuel (la page le garde ensuite en session). */
function panier_appliquer_code($conn, $uid, $code) {
    $r = panier_verifier_code($conn, $code, panier_contenu($conn, $uid)['sous_total']);
    return ['ok' => $r['ok'], 'message' => $r['message'], 'code' => $r['code']];
}

/**
 * Transforme le panier en commande (une ligne customer_order par produit, même référence),
 * puis le vide. Le tout dans une transaction : soit tout passe, soit rien.
 * @return array{reference: string, total: int}|null  null si le panier est vide.
 */
function panier_commander($conn, $uid) {
    $uid = (int) $uid;
    $panier = panier_contenu($conn, $uid);
    if (!$panier['lignes']) return null;

    $reference = 'VLT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO customer_order (uid, pid, p_name, p_price, p_qty, p_status, tr_id) VALUES (?, ?, ?, ?, ?, 'CONFIRMEE', ?)");
        foreach ($panier['lignes'] as $l) {
            $stmt->bind_param('iisiis', $uid, $l['id'], $l['titre'], $l['sous_total'], $l['quantite'], $reference);
            $stmt->execute();
        }
        $vider = $conn->prepare('DELETE FROM cart WHERE user_id = ?');
        $vider->bind_param('i', $uid);
        $vider->execute();
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
    return ['reference' => $reference, 'total' => $panier['total']];
}

/** Commandes du client, la plus récente d'abord, regroupées par référence. */
function commandes_du_client($conn, $uid) {
    $uid = (int) $uid;
    $stmt = $conn->prepare(
        'SELECT o.tr_id, o.pid, o.p_name, o.p_price, o.p_qty, o.p_status, p.product_image
         FROM customer_order o LEFT JOIN products p ON p.product_id = o.pid
         WHERE o.uid = ? ORDER BY o.id DESC'
    );
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $commandes = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $ref = (string) $r['tr_id'];
        $commandes[$ref] ??= ['reference' => $ref, 'statut' => $r['p_status'], 'total' => 0, 'lignes' => []];
        $commandes[$ref]['lignes'][] = [
            'titre' => $r['p_name'],
            'quantite' => (int) $r['p_qty'],
            'montant_texte' => prix_fcfa($r['p_price']),
            'image' => $r['product_image'] ? 'assets/prod_images/' . $r['product_image'] : null,
        ];
        $commandes[$ref]['total'] += (int) $r['p_price'];
    }
    foreach ($commandes as &$c) $c['total_texte'] = prix_fcfa($c['total']);
    return array_values($commandes);
}
