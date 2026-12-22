<?php
// Commande : zones de livraison, calcul des montants, passage de commande, historique.
// Aucun montant n'est jamais lu depuis le navigateur : tout est recalculé ici.
require_once __DIR__ . '/panier.php';
require_once __DIR__ . '/suivi.php';

const COMMANDE_SEUIL_PREPAIEMENT = 150000;
const COMMANDE_TAUX_PREPAIEMENT = 20;          // %
const COMMANDE_MODES_PAIEMENT = [
    'livraison'    => 'Paiement à la livraison',
    'mobile_money' => 'Orange Money / MTN MoMo',
    'trois_fois'   => 'Paiement en 3 fois',
];
const COMMANDE_STATUTS = [
    'en_attente_paiement' => 'En attente de paiement',
    'confirmee'    => 'Commande confirmée',
    'preparee'     => 'Préparée en entrepôt',
    'en_livraison' => 'En cours de livraison',
    'livree'       => 'Livrée',
    'annulee'      => 'Annulée',
];

/** Zones actives regroupées par ville : ['Douala' => [['id', 'quartier', 'frais', 'delai_jours'], …], …]. */
function commande_zones($conn) {
    $zones = [];
    $res = $conn->query('SELECT id, ville, quartier, frais, delai_jours FROM zones_livraison WHERE active = 1 ORDER BY ville, quartier');
    foreach ($res->fetch_all(MYSQLI_ASSOC) as $z) {
        $zones[$z['ville']][] = ['id' => (int) $z['id'], 'quartier' => $z['quartier'], 'frais' => (int) $z['frais'], 'delai_jours' => (int) $z['delai_jours']];
    }
    return $zones;
}

function commande_relais($conn) {
    $res = $conn->query('SELECT id, ville, nom, adresse, horaires FROM points_relais ORDER BY ville, nom');
    return array_map(fn($r) => ['id' => (int) $r['id']] + $r, $res->fetch_all(MYSQLI_ASSOC));
}

function commande_zone($conn, $id) {
    $stmt = $conn->prepare('SELECT id, ville, quartier, frais, delai_jours FROM zones_livraison WHERE id = ? AND active = 1');
    $id = (int) $id;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function commande_point_relais($conn, $id) {
    $stmt = $conn->prepare('SELECT id, ville, nom, adresse, horaires FROM points_relais WHERE id = ?');
    $id = (int) $id;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Montants de la commande pour le panier du client et ses choix.
 * $choix : mode_livraison ('domicile'|'relais'), zone_id, relais_id, mode_paiement, code (code promo de la session).
 * Toute autre clé (frais, total…) est ignorée.
 */
function commande_calculer($conn, $uid, array $choix) {
    $panier = panier_contenu($conn, $uid, $choix['code'] ?? null);
    $erreurs = [];
    $frais = 0;
    $zone = $relais = null;
    $mode_livraison = ($choix['mode_livraison'] ?? '') === 'relais' ? 'relais' : 'domicile';

    // La zone sert aussi à afficher le prix de la livraison à domicile quand le point relais est choisi.
    $zone = commande_zone($conn, $choix['zone_id'] ?? 0);
    if ($mode_livraison === 'relais') {
        $relais = commande_point_relais($conn, $choix['relais_id'] ?? 0);
        if (!$relais) $erreurs['livraison'] = 'Choisissez un point relais.';
    } else {
        if (!$zone && (int) ($choix['zone_id'] ?? 0) === 0) $erreurs['livraison'] = 'Choisissez votre quartier, ou un point relais.';
        elseif (!$zone) $erreurs['livraison'] = 'Nous ne livrons pas encore ce quartier. Choisissez un quartier de la liste ou un point relais.';
        elseif (!$panier['livraison_offerte']) $frais = (int) $zone['frais'];
    }

    $paiement = (string) ($choix['mode_paiement'] ?? '');
    $total = $panier['total'] + $frais;
    if ($paiement === 'carte') $erreurs['paiement'] = "Le paiement par carte n'est pas encore disponible.";
    elseif (!isset(COMMANDE_MODES_PAIEMENT[$paiement])) $erreurs['paiement'] = 'Choisissez un mode de paiement.';
    elseif ($paiement === 'trois_fois' && $total < CATALOGUE_SEUIL_3X) $erreurs['paiement'] = 'Le paiement en 3 fois demande au moins 50 000 FCFA.';

    // Prépaiement : seulement quand on paie à la livraison une grosse commande.
    $prepaiement = ($paiement === 'livraison' && $total > COMMANDE_SEUIL_PREPAIEMENT)
        ? (int) ceil($total * COMMANDE_TAUX_PREPAIEMENT / 100) : 0;

    return [
        'panier'          => $panier,
        'mode_livraison'  => $mode_livraison,
        'zone'            => $zone,
        'relais'          => $relais,
        'mode_paiement'   => $paiement,
        'sous_total'      => $panier['sous_total'],
        'economies'       => $panier['economies'],
        'remise'          => $panier['remise_code'],
        'code'            => $panier['code'],
        'frais_livraison' => $frais,
        'livraison_offerte' => $panier['livraison_offerte'],
        'total'           => $total,
        'prepaiement'     => $prepaiement,
        'echeance_3x'     => catalogue_echeance_3x($total),
        'erreurs'         => array_values($erreurs) === [] ? [] : $erreurs,
    ];
}

/** Version texte des montants, pour l'affichage. */
function commande_textes(array $c) {
    foreach (['sous_total', 'economies', 'remise', 'frais_livraison', 'total', 'prepaiement'] as $cle) {
        $c[$cle . '_texte'] = prix_fcfa($c[$cle]);
    }
    $c['echeance_3x_texte'] = $c['echeance_3x'] ? prix_fcfa($c['echeance_3x']) : null;
    return $c;
}

/** Téléphone camerounais normalisé (9 chiffres commençant par 6) ou null. */
function commande_normaliser_telephone($telephone) {
    $chiffres = preg_replace('/\D+/', '', (string) $telephone);
    if (strlen($chiffres) === 12 && str_starts_with($chiffres, '237')) $chiffres = substr($chiffres, 3);
    return preg_match('/^6\d{8}$/', $chiffres) ? $chiffres : null;
}

/**
 * Passe la commande : tout ou rien (transaction). Le stock baisse seulement s'il suffit,
 * ce qui départage deux clients sur le dernier article.
 * @return array{ok: true, reference: string, total: int, prepaiement: int}|array{ok: false, erreurs: array}
 */
function commande_passer($conn, $uid, array $choix) {
    $uid = (int) $uid;
    $erreurs = [];
    $nom = trim(preg_replace('/\s+/', ' ', (string) ($choix['nom'] ?? '')));
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) $erreurs['nom'] = 'Indiquez votre nom et prénom.';
    $telephone = commande_normaliser_telephone($choix['telephone'] ?? '');
    if ($telephone === null) $erreurs['telephone'] = 'Indiquez un numéro camerounais à 9 chiffres (ex. 6 77 00 00 00).';
    $repere = mb_substr(trim((string) ($choix['repere'] ?? '')), 0, 160);

    $c = commande_calculer($conn, $uid, $choix);
    $erreurs += $c['erreurs'];
    if (!$c['panier']['lignes']) $erreurs['panier'] = 'Votre panier est vide.';
    if ($erreurs) return ['ok' => false, 'erreurs' => $erreurs];

    $reference = 'VLT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $zone_id = $c['mode_livraison'] === 'domicile' ? ($c['zone']['id'] ?? null) : null;
    $relais_id = $c['relais']['id'] ?? null;
    // Commande à payer d'avance (Mobile Money, 3 fois, acompte) : elle attend le paiement,
    // vérifié par la boutique, avant d'être confirmée et préparée.
    $statut = ($c['mode_paiement'] !== 'livraison' || $c['prepaiement'] > 0) ? 'en_attente_paiement' : 'confirmee';
    // Toute erreur SQL lève une exception, donc annule la transaction (jamais de commande à moitié écrite).
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->begin_transaction();
    try {
        $stock = $conn->prepare('UPDATE products SET product_stock = product_stock - ? WHERE product_id = ? AND product_stock >= ?');
        foreach ($c['panier']['lignes'] as $l) {
            $stock->bind_param('iii', $l['quantite'], $l['id'], $l['quantite']);
            $stock->execute();
            if ($stock->affected_rows !== 1) {
                $conn->rollback();
                mysqli_report(MYSQLI_REPORT_OFF);
                return ['ok' => false, 'erreurs' => ['stock' => "Stock insuffisant pour « {$l['titre']} ». Modifiez la quantité ou retirez-le du panier."]];
            }
        }
        $stmt = $conn->prepare('INSERT INTO commandes (reference, uid, statut, nom, telephone, zone_id, relais_id, repere, mode_livraison, mode_paiement,
                sous_total, remise, code_promo, frais_livraison, total, prepaiement) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sisssiisssiisiii', $reference, $uid, $statut, $nom, $telephone, $zone_id, $relais_id, $repere, $c['mode_livraison'], $c['mode_paiement'],
            $c['sous_total'], $c['remise'], $c['code'], $c['frais_livraison'], $c['total'], $c['prepaiement']);
        $stmt->execute();
        $commande_id = $conn->insert_id;
        $ligne = $conn->prepare('INSERT INTO commande_lignes (commande_id, product_id, titre, prix_unitaire, quantite) VALUES (?, ?, ?, ?, ?)');
        foreach ($c['panier']['lignes'] as $l) {
            $ligne->bind_param('iisii', $commande_id, $l['id'], $l['titre'], $l['prix'], $l['quantite']);
            $ligne->execute();
        }
        commande_ajouter_etape($conn, $commande_id, $statut);
        $vider = $conn->prepare('DELETE FROM cart WHERE user_id = ?');
        $vider->bind_param('i', $uid);
        $vider->execute();
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    } finally {
        mysqli_report(MYSQLI_REPORT_OFF);
    }
    return ['ok' => true, 'reference' => $reference, 'total' => $c['total'], 'prepaiement' => $c['prepaiement']];
}

function commande_formater($conn, array $c) {
    $lignes = $conn->prepare('SELECT l.product_id, l.titre, l.prix_unitaire, l.quantite, p.product_image
            FROM commande_lignes l LEFT JOIN products p ON p.product_id = l.product_id WHERE l.commande_id = ? ORDER BY l.titre');
    $lignes->bind_param('i', $c['id']);
    $lignes->execute();
    $c['id'] = (int) $c['id'];
    foreach (['sous_total', 'remise', 'frais_livraison', 'total', 'prepaiement'] as $cle) {
        $c[$cle] = (int) $c[$cle];
        $c[$cle . '_texte'] = prix_fcfa($c[$cle]);
    }
    $c['statut_texte'] = COMMANDE_STATUTS[$c['statut']] ?? $c['statut'];
    $c['paiement_texte'] = COMMANDE_MODES_PAIEMENT[$c['mode_paiement']] ?? $c['mode_paiement'];
    $c['lignes'] = array_map(fn($l) => [
        'id' => (int) $l['product_id'],
        'titre' => $l['titre'],
        'prix_unitaire' => (int) $l['prix_unitaire'],
        'quantite' => (int) $l['quantite'],
        'montant_texte' => prix_fcfa($l['prix_unitaire'] * $l['quantite']),
        'image' => $l['product_image'] ? 'assets/prod_images/' . $l['product_image'] : null,
    ], $lignes->get_result()->fetch_all(MYSQLI_ASSOC));
    $c['nombre'] = array_sum(array_column($c['lignes'], 'quantite'));
    return $c;
}

const COMMANDE_SELECT = "SELECT c.*, CONCAT(z.quartier, ', ', z.ville) AS zone, r.nom AS relais, r.adresse AS relais_adresse
        FROM commandes c
        LEFT JOIN zones_livraison z ON z.id = c.zone_id
        LEFT JOIN points_relais r ON r.id = c.relais_id";

/** Commande d'un client par sa référence ; null si elle n'existe pas ou appartient à un autre client. */
function commande_par_reference($conn, $uid, $reference) {
    $uid = (int) $uid;
    $reference = (string) $reference;
    $stmt = $conn->prepare(COMMANDE_SELECT . ' WHERE c.reference = ? AND c.uid = ?');
    $stmt->bind_param('si', $reference, $uid);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc();
    return $c ? commande_formater($conn, $c) : null;
}

/** Commandes du client, la plus récente d'abord. */
function commandes_du_client($conn, $uid) {
    $uid = (int) $uid;
    $stmt = $conn->prepare(COMMANDE_SELECT . ' WHERE c.uid = ? ORDER BY c.cree_le DESC, c.id DESC');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    return array_map(fn($c) => commande_formater($conn, $c), $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}
