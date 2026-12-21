<?php
// Session sécurisée + jeton anti-CSRF.  À inclure en tête de chaque page ou API.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                                   // inaccessible au JavaScript
        'samesite' => 'Lax',                                  // pas envoyé par les formulaires d'autres sites
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('volta_session');
    session_start();
}

/** Client connecté (['id', 'prenom']) ou null. */
function client_connecte() {
    return isset($_SESSION['uid']) ? ['id' => (int) $_SESSION['uid'], 'prenom' => (string) $_SESSION['uname']] : null;
}

function ouvrir_session_client(array $client) {
    session_regenerate_id(true);                              // empêche la fixation de session
    $_SESSION['uid'] = $client['id'];
    $_SESSION['uname'] = $client['prenom'];
}

function fermer_session_client() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrf_jeton() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_valide($jeton) {
    return is_string($jeton) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $jeton);
}
