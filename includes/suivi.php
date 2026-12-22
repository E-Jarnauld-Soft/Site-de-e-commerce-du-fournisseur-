<?php
// Suivi des commandes : étapes datées, changement de statut, administration, avis après livraison.

// Ordre de progression ; « annulee » est à part (possible tant que la commande n'est pas livrée).
const SUIVI_ORDRE = ['en_attente_paiement', 'confirmee', 'preparee', 'en_livraison', 'livree'];
const AVIS_TEXTE_MAX = 1000;

function commande_ajouter_etape($conn, $commande_id, $statut, $note = '') {
    $commande_id = (int) $commande_id;
    $note = mb_substr(trim((string) $note), 0, 160);
    $stmt = $conn->prepare('INSERT INTO commande_etapes (commande_id, statut, note) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $commande_id, $statut, $note);
    $stmt->execute();
}

/** Étapes d'une commande, de la plus ancienne à la plus récente. */
function commande_etapes($conn, $commande_id) {
    $commande_id = (int) $commande_id;
    $stmt = $conn->prepare('SELECT statut, note, cree_le FROM commande_etapes WHERE commande_id = ? ORDER BY cree_le, id');
    $stmt->bind_param('i', $commande_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Statuts vers lesquels une commande peut passer depuis $statut (en avant, ou annulée). */
function commande_statuts_suivants($statut) {
    $rang = array_search($statut, SUIVI_ORDRE, true);
    if ($rang === false || $statut === 'livree') return [];
    return [...array_slice(SUIVI_ORDRE, $rang + 1), 'annulee'];
}

/**
 * Fait avancer une commande. Refuse un statut inconnu, un retour en arrière, le même statut,
 * et tout changement après « livrée » ou « annulée ». L'annulation remet le stock.
 */
function commande_changer_statut($conn, int $commande_id, string $statut, string $note = ''): bool {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT statut, stock_preleve FROM commandes WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $commande_id);
        $stmt->execute();
        [$actuel, $stock_preleve] = $stmt->get_result()->fetch_row() ?? [null, 0];
        if ($actuel === null || !in_array($statut, commande_statuts_suivants($actuel), true)) {
            $conn->rollback();
            return false;
        }
        $maj = $conn->prepare('UPDATE commandes SET statut = ? WHERE id = ?');
        $maj->bind_param('si', $statut, $commande_id);
        $maj->execute();
        // Les commandes reprises de l'ancien site (stock_preleve = 0) n'avaient rien retiré du stock.
        if ($statut === 'annulee' && (int) $stock_preleve === 1) {
            $remettre = $conn->prepare('UPDATE products p JOIN commande_lignes l ON l.product_id = p.product_id
                    SET p.product_stock = p.product_stock + l.quantite WHERE l.commande_id = ?');
            $remettre->bind_param('i', $commande_id);
            $remettre->execute();
        }
        commande_ajouter_etape($conn, $commande_id, $statut, $note);
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    } finally {
        mysqli_report(MYSQLI_REPORT_OFF);
    }
}

function est_admin($conn, $uid) {
    $uid = (int) $uid;
    if ($uid <= 0) return false;
    $stmt = $conn->prepare('SELECT est_admin FROM user_info WHERE user_id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    return (int) ($stmt->get_result()->fetch_row()[0] ?? 0) === 1;
}

/** Commandes de tous les clients (les plus récentes d'abord), éventuellement d'un seul statut. */
function commandes_admin($conn, $statut = '', $limite = 200) {
    $limite = max(1, min((int) $limite, 500));
    if ($statut !== '' && isset(COMMANDE_STATUTS[$statut])) {
        $stmt = $conn->prepare(COMMANDE_SELECT . ' WHERE c.statut = ? ORDER BY c.cree_le DESC, c.id DESC LIMIT ?');
        $stmt->bind_param('si', $statut, $limite);
    } else {
        $stmt = $conn->prepare(COMMANDE_SELECT . ' ORDER BY c.cree_le DESC, c.id DESC LIMIT ?');
        $stmt->bind_param('i', $limite);
    }
    $stmt->execute();
    return array_map(fn($c) => commande_formater($conn, $c), $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/** Le client a reçu ce produit (commande livrée) et ne l'a pas encore noté. */
function avis_peut_noter($conn, $uid, $pid) {
    $uid = (int) $uid;
    $pid = (int) $pid;
    $stmt = $conn->prepare("SELECT 1 FROM commandes c JOIN commande_lignes l ON l.commande_id = c.id
            WHERE c.uid = ? AND l.product_id = ? AND c.statut = 'livree'
              AND NOT EXISTS (SELECT 1 FROM avis a WHERE a.user_id = c.uid AND a.product_id = l.product_id) LIMIT 1");
    $stmt->bind_param('ii', $uid, $pid);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_row();
}

/** @return array{ok: true}|array{ok: false, erreur: string} */
function avis_publier($conn, $uid, $pid, $note, $texte) {
    $note = filter_var($note, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    if ($note === false) return ['ok' => false, 'erreur' => 'Choisissez une note de 1 à 5 étoiles.'];
    $texte = trim(str_replace("\r\n", "\n", (string) $texte));
    if (!mb_check_encoding($texte, 'UTF-8') || mb_strlen($texte) > AVIS_TEXTE_MAX) {
        return ['ok' => false, 'erreur' => 'Votre avis doit faire au plus 1 000 caractères.'];
    }
    if (!avis_peut_noter($conn, $uid, $pid)) {
        return ['ok' => false, 'erreur' => 'Vous pourrez noter ce produit une fois livré (un avis par produit).'];
    }
    $uid = (int) $uid;
    $pid = (int) $pid;
    $stmt = $conn->prepare('INSERT IGNORE INTO avis (product_id, user_id, note, texte) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('iiis', $pid, $uid, $note, $texte);
    $stmt->execute();
    return $stmt->affected_rows === 1 ? ['ok' => true] : ['ok' => false, 'erreur' => 'Vous avez déjà noté ce produit.'];
}
