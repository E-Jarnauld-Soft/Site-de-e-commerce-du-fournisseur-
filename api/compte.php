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

// Frein aux essais en rafale : compté en base par compte ET par IP (includes/auth.php).
// REMOTE_ADDR et non X-Forwarded-For, que le client peut inventer. Derrière un proxy
// de confiance (Caddy, Nginx), c'est le proxy qui doit fixer REMOTE_ADDR.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

if ($action === 'connexion') {
    $email = (string) ($d['email'] ?? '');
    if (auth_est_bloque($conn, $email, $ip)) {
        repondre(['erreur' => 'Trop d\'essais. Patientez 15 minutes avant de réessayer.'], 429);
    }
    $client = auth_verifier_identifiants($conn, $email, $d['mot_de_passe'] ?? '');
    if ($client === null) {
        auth_noter_echec($conn, $email, $ip);
        repondre(['erreur' => 'E-mail ou mot de passe incorrect.'], 401);
    }
    auth_effacer_echecs($conn, $email);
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
