<?php
// Tests de l'inscription et de la connexion.  Lancer : php tests/auth_test.php
require __DIR__ . '/outils.php';
require __DIR__ . '/../includes/auth.php';

$email = 'test.auth@volta.test';
nettoyer_client_test($conn, $email);

$valide = [
    'prenom' => 'Awa', 'nom' => 'Ngono', 'email' => $email,
    'mot_de_passe' => 'Secret-2027!', 'telephone' => '+237 6 91 23 45 67',
    'adresse' => 'Bonamoussadi, Douala', 'ville' => 'Douala',
];

echo "Validation de l'inscription" . PHP_EOL;
verifier(auth_valider_inscription($valide) === [], "des données correctes ne donnent aucune erreur");
$e = auth_valider_inscription(['email' => 'pas-un-email'] + $valide);
verifier(isset($e['email']), "un e-mail invalide est refusé");
$e = auth_valider_inscription(['mot_de_passe' => 'court'] + $valide);
verifier(isset($e['mot_de_passe']), "un mot de passe de moins de 8 caractères est refusé");
$e = auth_valider_inscription(['telephone' => '12345'] + $valide);
verifier(isset($e['telephone']), "un numéro de téléphone invalide est refusé");
$e = auth_valider_inscription(['prenom' => ''] + $valide);
verifier(isset($e['prenom']), "le prénom est obligatoire");
$e = auth_valider_inscription(['prenom' => 'Jean-Éric'] + $valide);
verifier(!isset($e['prenom']), "un prénom composé avec accent est accepté");

echo "Téléphone" . PHP_EOL;
verifier(normaliser_telephone('+237 6 91 23 45 67') === '691234567', "+237 et espaces retirés");
verifier(normaliser_telephone('691234567') === '691234567', "numéro à 9 chiffres accepté");
verifier(normaliser_telephone('00237691234567') === '691234567', "préfixe 00237 retiré");
verifier(normaliser_telephone('591234567') === null, "un numéro qui ne commence pas par 6 ou 2 est refusé");

echo "Inscription" . PHP_EOL;
$r = auth_inscrire($conn, $valide);
verifier($r['ok'] === true, "l'inscription réussit");
$r2 = auth_inscrire($conn, $valide);
verifier($r2['ok'] === false && isset($r2['erreurs']['email']), "le même e-mail ne peut pas s'inscrire deux fois");

$stmt = $conn->prepare('SELECT password, mobile FROM user_info WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$ligne = $stmt->get_result()->fetch_assoc();
verifier(str_starts_with($ligne['password'], '$2y$'), "le mot de passe est haché avec bcrypt, pas md5");
verifier($ligne['mobile'] === '691234567', "le téléphone est enregistré normalisé");

echo "Connexion" . PHP_EOL;
$client = auth_verifier_identifiants($conn, $email, 'Secret-2027!');
verifier($client !== null && $client['prenom'] === 'Awa', "le bon mot de passe connecte le client");
verifier(auth_verifier_identifiants($conn, $email, 'mauvais') === null, "un mauvais mot de passe est refusé");
verifier(auth_verifier_identifiants($conn, "' OR '1'='1", "' OR '1'='1") === null, "l'injection SQL ne connecte personne");
verifier(auth_verifier_identifiants($conn, 'inconnu@volta.test', 'x') === null, "un e-mail inconnu est refusé");

echo "Migration des anciens mots de passe md5" . PHP_EOL;
$ancien = md5('ancien-mdp');
$stmt = $conn->prepare('UPDATE user_info SET password = ? WHERE email = ?');
$stmt->bind_param('ss', $ancien, $email);
$stmt->execute();
$client = auth_verifier_identifiants($conn, $email, 'ancien-mdp');
verifier($client !== null, "un client avec un ancien mot de passe md5 peut encore se connecter");
$stmt = $conn->prepare('SELECT password FROM user_info WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
verifier(str_starts_with($stmt->get_result()->fetch_assoc()['password'], '$2y$'), "son mot de passe est alors re-haché en bcrypt");

echo "Frein aux essais en rafale (compté en base, pas en session)" . PHP_EOL;
$ip = '203.0.113.7';
$conn->query("DELETE FROM tentatives_connexion WHERE cle IN ('ip:203.0.113.7', 'ip:198.51.100.9')");
auth_effacer_echecs($conn, $email);
verifier(auth_est_bloque($conn, $email, $ip) === false, "au départ, personne n'est bloqué");
for ($k = 0; $k < AUTH_ECHECS_MAX_EMAIL; $k++) auth_noter_echec($conn, $email, $ip);
verifier(auth_est_bloque($conn, $email, '198.51.100.9') === true, "après 5 échecs, le compte est bloqué même depuis une autre IP");
verifier(auth_est_bloque($conn, 'autre@volta.test', '198.51.100.9') === false, "un autre compte depuis une autre IP n'est pas bloqué");
auth_effacer_echecs($conn, $email);
verifier(auth_est_bloque($conn, $email, '198.51.100.9') === false, "une connexion réussie efface les échecs du compte");
verifier(auth_est_bloque($conn, 'x@volta.test', $ip) === false && auth_compter_echecs_ip($conn, $ip) === AUTH_ECHECS_MAX_EMAIL, "mais pas ceux de l'IP (sinon un attaquant les remettrait à zéro)");
for ($k = AUTH_ECHECS_MAX_EMAIL; $k < AUTH_ECHECS_MAX_IP; $k++) auth_noter_echec($conn, "cible$k@volta.test", $ip);
verifier(auth_est_bloque($conn, 'nouveau@volta.test', $ip) === true, "une IP qui essaie beaucoup de comptes est bloquée");
$conn->query("DELETE FROM tentatives_connexion WHERE cle LIKE 'ip:203.0.113.7' OR cle LIKE 'email:cible%'");

nettoyer_client_test($conn, $email);
bilan();
