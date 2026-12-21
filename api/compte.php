<?php
// API du compte client (JSON).  Toutes les actions : POST + en-tête X-CSRF.
//   POST api/compte.php?action=connexion    {email, mot_de_passe}
//   POST api/compte.php?action=inscription  {prenom, nom, email, mot_de_passe, telephone, adresse, ville}
//   POST api/compte.php?action=deconnexion
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/json.php';
require __DIR__ . '/../includes/auth.php';

exiger_post_csrf();
$action = $_GET['action'] ?? '';
$d = corps_json();

// Frein simple aux essais en rafale : 5 échecs → 1 minute d'attente (par session).
function trop_d_essais() {
    $e = $_SESSION['echecs_connexion'] ?? ['n' => 0, 't' => 0];
    return $e['n'] >= 5 && time() - $e['t'] < 60;
}

if ($action === 'connexion') {
    if (trop_d_essais()) repondre(['erreur' => 'Trop d\'essais. Patientez une minute.'], 429);
    $client = auth_verifier_identifiants($conn, $d['email'] ?? '', $d['mot_de_passe'] ?? '');
    if ($client === null) {
        $e = $_SESSION['echecs_connexion'] ?? ['n' => 0, 't' => 0];
        $_SESSION['echecs_connexion'] = ['n' => $e['n'] + 1, 't' => time()];
        repondre(['erreur' => 'E-mail ou mot de passe incorrect.'], 401);
    }
    unset($_SESSION['echecs_connexion']);
    ouvrir_session_client($client);
    repondre(['ok' => true, 'prenom' => $client['prenom'], 'csrf' => csrf_jeton()]);
}

if ($action === 'inscription') {
    $r = auth_inscrire($conn, $d);
    if (!$r['ok']) repondre(['erreurs' => $r['erreurs']], 422);
    ouvrir_session_client(auth_verifier_identifiants($conn, $d['email'], $d['mot_de_passe']));
    repondre(['ok' => true, 'csrf' => csrf_jeton()]);
}

if ($action === 'deconnexion') {
    fermer_session_client();
    repondre(['ok' => true]);
}

repondre(['erreur' => 'Action inconnue.'], 400);
