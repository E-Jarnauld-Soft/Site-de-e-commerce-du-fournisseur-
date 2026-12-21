<?php
// Réponses JSON communes aux API.

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function repondre($donnees, $code = 200) {
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Les actions qui modifient quelque chose exigent POST + le jeton CSRF (en-tête X-CSRF). */
function exiger_post_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') repondre(['erreur' => 'Méthode non autorisée.'], 405);
    if (!csrf_valide($_SERVER['HTTP_X_CSRF'] ?? '')) repondre(['erreur' => 'Session expirée, rechargez la page.'], 403);
}

/** Corps JSON de la requête. */
function corps_json() {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}
