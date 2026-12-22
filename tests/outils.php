<?php
// Les tests modifient la base : ils ne s'exécutent qu'en ligne de commande, jamais par le web.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Petit outil de test partagé : pas de framework, juste des vérifications lisibles.
require_once __DIR__ . '/../dbconnect.php';

$echecs = 0;

function verifier($condition, $message) {
    global $echecs;
    echo ($condition ? "  OK    " : "  ECHEC ") . $message . PHP_EOL;
    if (!$condition) $echecs++;
}

function bilan() {
    global $echecs;
    echo PHP_EOL . ($echecs === 0 ? "Tous les tests passent." : "$echecs test(s) en échec.") . PHP_EOL;
    exit($echecs === 0 ? 0 : 1);
}

// Supprime tout ce qu'un client de test a laissé dans la base.
function nettoyer_client_test($conn, $email) {
    $stmt = $conn->prepare('SELECT user_id FROM user_info WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $ligne) {
        $uid = (int) $ligne['user_id'];
        $conn->query("DELETE FROM cart WHERE user_id = $uid");
        $conn->query("DELETE FROM customer_order WHERE uid = $uid");
        $conn->query("DELETE l FROM commande_lignes l JOIN commandes c ON c.id = l.commande_id WHERE c.uid = $uid");
        if ($conn->query("SHOW TABLES LIKE 'commande_etapes'")->num_rows) {
            $conn->query("DELETE e FROM commande_etapes e JOIN commandes c ON c.id = e.commande_id WHERE c.uid = $uid");
        }
        $conn->query("DELETE FROM commandes WHERE uid = $uid");
        $conn->query("DELETE FROM avis WHERE user_id = $uid");
        $conn->query("DELETE FROM user_info WHERE user_id = $uid");
    }
}
