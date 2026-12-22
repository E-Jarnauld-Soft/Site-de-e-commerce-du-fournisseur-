<?php
// API des avis clients (JSON).
//   POST api/avis.php  {id, note, texte}  → {ok}  ou  401 / 422 {erreur}
// Seul un client dont la commande contenant ce produit est livrée peut le noter, une fois.
require __DIR__ . '/../dbconnect.php';
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/json.php';
require __DIR__ . '/../includes/commande.php';

exiger_post_csrf();
$client = client_connecte();
if ($client === null) repondre(['erreur' => 'Connectez-vous pour donner votre avis.', 'connexion' => true], 401);
$corps = corps_json();
$r = avis_publier($conn, $client['id'], (int) ($corps['id'] ?? 0), $corps['note'] ?? null, is_string($corps['texte'] ?? null) ? $corps['texte'] : '');
if (!$r['ok']) repondre(['erreur' => $r['erreur']], 422);
repondre(['ok' => true]);
