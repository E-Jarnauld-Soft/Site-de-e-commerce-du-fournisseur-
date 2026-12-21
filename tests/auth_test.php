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

echo "Frein aux essais en rafale (compté en base, avant la vérification)" . PHP_EOL;
$conn->query('DELETE FROM tentatives_connexion');
$ip = '203.0.113.7';
$autre_ip = '198.51.100.9';

for ($k = 0; $k < AUTH_MAX_EMAIL_IP; $k++) $ok = auth_reserver_essai($conn, $email, $ip);
verifier($ok === true, "les " . AUTH_MAX_EMAIL_IP . " premiers essais sont autorisés");
verifier(auth_reserver_essai($conn, $email, $ip) === false, "l'essai suivant depuis la même IP est refusé");
verifier(auth_reserver_essai($conn, $email, $autre_ip) === true, "le vrai client, depuis une autre IP, n'est pas bloqué par l'attaquant");
verifier(auth_reserver_essai($conn, 'autre@volta.test', $autre_ip) === true, "un autre compte n'est pas touché");

$conn->query('DELETE FROM tentatives_connexion');
for ($k = 0; $k < AUTH_MAX_IP; $k++) auth_reserver_essai($conn, "cible$k@volta.test", $ip);
verifier(auth_reserver_essai($conn, 'nouveau@volta.test', $ip) === false, "une IP qui essaie beaucoup de comptes est bloquée");

$conn->query('DELETE FROM tentatives_connexion');
for ($k = 0; $k < AUTH_MAX_EMAIL; $k++) auth_reserver_essai($conn, $email, "10.0." . intdiv($k, 250) . "." . ($k % 250));
verifier(auth_reserver_essai($conn, $email, '10.9.9.9') === false, "une attaque répartie sur " . AUTH_MAX_EMAIL . " IP finit par bloquer le compte");

$conn->query('DELETE FROM tentatives_connexion');
auth_reserver_essai($conn, $email, $ip);
auth_reserver_essai($conn, $email, $ip);
auth_connexion_reussie($conn, $email, $ip);
verifier(auth_compter($conn, auth_cle_email_ip($email, $ip)) === 0, "une connexion réussie efface les échecs du compte");
verifier(auth_compter($conn, 'ip:' . auth_ip_groupe($ip)) === 1, "et ne retire de l'IP que l'essai réussi (pas de remise à zéro)");

$long = str_repeat('a', 400) . '@volta.test';
for ($k = 0; $k < AUTH_MAX_EMAIL_IP; $k++) auth_reserver_essai($conn, $long, $autre_ip);
verifier(auth_reserver_essai($conn, $long, $autre_ip) === false, "un e-mail de 400 caractères est compté lui aussi");
verifier(strlen(auth_cle_email_ip($long, $ip)) < 100, "les clés ont une longueur fixe (empreinte)");
verifier(auth_cle_email_ip('Awa@Volta.test ', $ip) === auth_cle_email_ip('awa@volta.test', $ip), "majuscules et espaces ne créent pas un nouveau compteur");
$conn->query('DELETE FROM tentatives_connexion');

echo "Identité canonique et IPv6" . PHP_EOL;
$conn->query('DELETE FROM tentatives_connexion');
$variantes = ['tëst.auth@volta.test', 'tèst.auth@volta.test', 'têst.auth@volta.test', 'TÉST.auth@volta.test', 'tést.auth@volta.test', 'test.äuth@volta.test'];
verifier(auth_verifier_identifiants($conn, $variantes[0], 'ancien-mdp') === null, "un e-mail accentué ne peut pas se connecter (ASCII strict)");
verifier(auth_reserver_essai($conn, $variantes[1], $ip) === false, "un essai avec une adresse accentuée est refusé d'office");
foreach ($variantes as $v) auth_reserver_essai($conn, $v, $ip);
verifier(auth_compter($conn, auth_cle_email($email)) === 0, "et ne consomme pas le compteur du vrai compte");
verifier(auth_compter($conn, 'ip:' . $ip) === count($variantes) + 1, "mais compte bien pour l'IP");
$conn->query('DELETE FROM tentatives_connexion');
auth_reserver_essai($conn, $email, $ip);
auth_reserver_essai($conn, 'personne.ici@volta.test', $ip);
$cles = array_column($conn->query("SELECT cle FROM tentatives_connexion WHERE cle LIKE 'e:%'")->fetch_all(MYSQLI_ASSOC), 'cle');
verifier(count($cles) === 2 && strlen($cles[0]) === strlen($cles[1]), "compte existant ou non : clés de même forme (rien à deviner)");
$conn->query('DELETE FROM tentatives_connexion');
for ($k = 1; $k <= AUTH_MAX_EMAIL_IP; $k++) auth_reserver_essai($conn, $email, "2001:db8:1:2::$k");
verifier(auth_reserver_essai($conn, $email, '2001:db8:1:2:ffff::9') === false, "toutes les adresses d'un même bloc IPv6 /64 partagent un compteur");
verifier(auth_reserver_essai($conn, $email, '2001:db8:9:9::1') === true, "un autre bloc IPv6 a son propre compteur");
verifier(auth_ip_groupe('203.0.113.7') === '203.0.113.7', "une IPv4 reste telle quelle");
verifier(AUTH_MAX_EMAIL <= 20, "le plafond par compte reste bas (" . AUTH_MAX_EMAIL . " / 15 min)");
$conn->query('DELETE FROM tentatives_connexion');

nettoyer_client_test($conn, $email);
bilan();
