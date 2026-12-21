<?php
// Inscription et connexion des clients.
// - Requêtes préparées uniquement.
// - Mots de passe hachés avec password_hash (bcrypt) ; les anciens md5 sont
//   acceptés une dernière fois puis re-hachés automatiquement (migration douce).

const AUTH_MDP_MIN = 8;

// ─── Frein aux essais en rafale ─────────────────────────────────────────
// Compté en base (jeter son cookie ne sert à rien) et AVANT de vérifier le
// mot de passe, en une instruction atomique : 50 requêtes simultanées ne
// peuvent pas passer entre la lecture et l'écriture du compteur.
//   - 5 essais par couple (e-mail, IP) : un attaquant ne bloque que lui-même ;
//   - 20 par IP, tous comptes confondus ;
//   - 50 par e-mail, toutes IP confondues : seule une attaque massive et
//     répartie bloque le vrai client.
const AUTH_MAX_EMAIL_IP = 5;
const AUTH_MAX_IP       = 20;
const AUTH_MAX_EMAIL    = 50;
const AUTH_FENETRE      = 900;  // 15 minutes

function auth_email_normalise($email) {
    return mb_strtolower(trim((string) $email));
}

// Empreintes de longueur fixe : aucun e-mail, même de 400 caractères ou aux
// accents trompeurs, ne peut faire échouer l'écriture du compteur.
function auth_cle_email($email) {
    return 'e:' . hash('sha256', auth_email_normalise($email));
}

function auth_cle_email_ip($email, $ip) {
    return 'ei:' . hash('sha256', auth_email_normalise($email) . '|' . $ip);
}

/** Incrémente le compteur d'une clé et renvoie sa nouvelle valeur (atomique). */
function auth_incrementer($conn, $cle) {
    $maintenant = time();
    $limite = $maintenant - AUTH_FENETRE;
    // LAST_INSERT_ID(expr) mémorise la nouvelle valeur pour CETTE connexion :
    // on la relit sans seconde requête, donc sans fenêtre de course.
    $stmt = $conn->prepare(
        'INSERT INTO tentatives_connexion (cle, echecs, premier_le, dernier_le) VALUES (?, 1, ?, ?)
         ON DUPLICATE KEY UPDATE
           echecs = LAST_INSERT_ID(IF(premier_le > ?, echecs + 1, 1)),
           premier_le = IF(premier_le > ?, premier_le, VALUES(premier_le)),
           dernier_le = VALUES(dernier_le)'
    );
    $stmt->bind_param('siiii', $cle, $maintenant, $maintenant, $limite, $limite);
    if (!$stmt->execute()) return PHP_INT_MAX;        // en cas de doute, on bloque
    // 1 ligne touchée = nouvelle ligne (compteur à 1) ; 2 = ligne mise à jour.
    return $stmt->affected_rows === 1 ? 1 : (int) $conn->insert_id;
}

function auth_compter($conn, $cle) {
    $limite = time() - AUTH_FENETRE;
    $stmt = $conn->prepare('SELECT echecs FROM tentatives_connexion WHERE cle = ? AND premier_le > ?');
    $stmt->bind_param('si', $cle, $limite);
    $stmt->execute();
    $ligne = $stmt->get_result()->fetch_assoc();
    return $ligne ? (int) $ligne['echecs'] : 0;
}

/** Compte l'essai et dit s'il est autorisé. À appeler AVANT de vérifier le mot de passe. */
function auth_reserver_essai($conn, $email, $ip) {
    $par_couple = auth_incrementer($conn, auth_cle_email_ip($email, $ip));
    $par_ip     = auth_incrementer($conn, 'ip:' . $ip);
    $par_email  = auth_incrementer($conn, auth_cle_email($email));
    return $par_couple <= AUTH_MAX_EMAIL_IP && $par_ip <= AUTH_MAX_IP && $par_email <= AUTH_MAX_EMAIL;
}

/** Connexion réussie : on efface les compteurs du compte, et on rend à l'IP le seul essai réussi. */
function auth_connexion_reussie($conn, $email, $ip) {
    $stmt = $conn->prepare('DELETE FROM tentatives_connexion WHERE cle IN (?, ?)');
    $a = auth_cle_email_ip($email, $ip);
    $b = auth_cle_email($email);
    $stmt->bind_param('ss', $a, $b);
    $stmt->execute();
    $cle_ip = 'ip:' . $ip;
    $stmt = $conn->prepare('UPDATE tentatives_connexion SET echecs = GREATEST(echecs - 1, 0) WHERE cle = ?');
    $stmt->bind_param('s', $cle_ip);
    $stmt->execute();
}

/**
 * Ramène un numéro camerounais à ses 9 chiffres (ex. 691234567), ou null s'il est invalide.
 * Accepte : espaces, points, tirets, préfixes +237 ou 00237.
 * Mobiles : commencent par 6 ; fixes : par 2.
 */
function normaliser_telephone($brut) {
    $chiffres = preg_replace('/\D+/', '', (string) $brut);
    if (str_starts_with($chiffres, '00237')) $chiffres = substr($chiffres, 5);
    elseif (strlen($chiffres) === 12 && str_starts_with($chiffres, '237')) $chiffres = substr($chiffres, 3);
    return preg_match('/^[62]\d{8}$/', $chiffres) ? $chiffres : null;
}

/** Renvoie un tableau [champ => message] ; vide si tout est correct. */
function auth_valider_inscription(array $d) {
    $erreurs = [];
    $nom_valide = '/^[\p{L}][\p{L}\' -]{0,49}$/u';
    if (!preg_match($nom_valide, trim($d['prenom'] ?? ''))) $erreurs['prenom'] = 'Indiquez votre prénom.';
    if (!preg_match($nom_valide, trim($d['nom'] ?? '')))    $erreurs['nom'] = 'Indiquez votre nom.';
    if (!filter_var(trim($d['email'] ?? ''), FILTER_VALIDATE_EMAIL)) $erreurs['email'] = 'Cette adresse e-mail n\'est pas valide.';
    if (mb_strlen($d['mot_de_passe'] ?? '') < AUTH_MDP_MIN) $erreurs['mot_de_passe'] = 'Au moins ' . AUTH_MDP_MIN . ' caractères.';
    if (normaliser_telephone($d['telephone'] ?? '') === null) $erreurs['telephone'] = 'Numéro camerounais à 9 chiffres (ex. 6 91 23 45 67).';
    if (mb_strlen(trim($d['adresse'] ?? '')) < 3) $erreurs['adresse'] = 'Indiquez votre quartier ou votre adresse.';
    if (mb_strlen(trim($d['ville'] ?? '')) < 2)   $erreurs['ville'] = 'Indiquez votre ville.';
    return $erreurs;
}

/** @return array{ok: bool, erreurs: array<string,string>} */
function auth_inscrire($conn, array $d) {
    $erreurs = auth_valider_inscription($d);
    if ($erreurs) return ['ok' => false, 'erreurs' => $erreurs];

    $email = mb_strtolower(trim($d['email']));
    $stmt = $conn->prepare('SELECT 1 FROM user_info WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['ok' => false, 'erreurs' => ['email' => 'Un compte existe déjà avec cette adresse.']];
    }

    $prenom = trim($d['prenom']);
    $nom = trim($d['nom']);
    $hache = password_hash($d['mot_de_passe'], PASSWORD_DEFAULT);
    $tel = normaliser_telephone($d['telephone']);
    $adresse = trim($d['adresse']);
    $ville = trim($d['ville']);
    $stmt = $conn->prepare('INSERT INTO user_info (first_name, last_name, email, password, mobile, address1, address2) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssss', $prenom, $nom, $email, $hache, $tel, $adresse, $ville);
    $stmt->execute();
    return ['ok' => true, 'erreurs' => []];
}

/** Renvoie ['id', 'prenom'] si les identifiants sont bons, sinon null. */
function auth_verifier_identifiants($conn, $email, $mot_de_passe) {
    $email = mb_strtolower(trim((string) $email));
    $stmt = $conn->prepare('SELECT user_id, first_name, password FROM user_info WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $ligne = $stmt->get_result()->fetch_assoc();
    if (!$ligne) {
        password_verify((string) $mot_de_passe, '$2y$10$qMFW1k9.VQ27dnhN/YUM7exm9aBZKXGnj2uJJLPr2ZvczWpVZXJDq'); // même durée qu'un vrai essai
        return null;
    }

    $stocke = $ligne['password'];
    $ancien_md5 = preg_match('/^[a-f0-9]{32}$/', $stocke) === 1;
    $ok = $ancien_md5
        ? hash_equals($stocke, md5((string) $mot_de_passe))
        : password_verify((string) $mot_de_passe, $stocke);
    if (!$ok) return null;

    if ($ancien_md5 || password_needs_rehash($stocke, PASSWORD_DEFAULT)) {
        $nouveau = password_hash((string) $mot_de_passe, PASSWORD_DEFAULT);
        $id = (int) $ligne['user_id'];
        $maj = $conn->prepare('UPDATE user_info SET password = ? WHERE user_id = ?');
        $maj->bind_param('si', $nouveau, $id);
        $maj->execute();
    }
    return ['id' => (int) $ligne['user_id'], 'prenom' => $ligne['first_name']];
}
