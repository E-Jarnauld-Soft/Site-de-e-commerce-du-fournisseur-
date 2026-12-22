<?php
// Gabarit commun à toutes les pages, fidèle à la maquette du thème 3 :
// barre d'annonces, en-tête avec recherche, rangée des rayons, notification.
// Usage :
//   page_debut(['titre' => 'Mon panier', 'classe' => 'page-interieure']);
//   ... contenu ...
//   page_fin(['assets/js/panier.js']);
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/panier.php';
require_once __DIR__ . '/commande.php';

function e($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function icone($nom, $taille = 20) {
    $traces = [
        'recherche' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'compte'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'panier'    => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.2"/>',
        'fleche'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'chevron'   => '<path d="m6 9 6 6 6-6"/>',
        'camion'    => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'bouclier'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'mobile'    => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>',
        'croix'     => '<path d="M6 6l12 12M18 6 6 18"/>',
        'coche'     => '<path d="m5 12 5 5 9-10"/>',
        'coeur'     => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
        'retour'    => '<path d="M4 12a8 8 0 0 1 14-5.3L20 9M20 4v5h-5M20 12a8 8 0 0 1-14 5.3L4 15M4 20v-5h5"/>',
        'etoile'    => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'bulle'     => '<path d="M4 20l1.3-3.9A8 8 0 1 1 8 19.1z"/><path d="M9 10h.01M12 10h.01M15 10h.01"/>',
        'moins'     => '<path d="M5 12h14"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
    ];
    return '<svg width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" aria-hidden="true">' . $traces[$nom] . '</svg>';
}

function page_debut(array $o = []) {
    global $conn;
    $titre = isset($o['titre']) ? $o['titre'] . ' — Volta' : 'Volta — Votre boutique en ligne au Cameroun';
    $description = $o['description'] ?? 'Volta : téléphones, électroménager, informatique, maison, beauté et mode. Livraison rapide, paiement Mobile Money.';
    $client = client_connecte();
    $nb_panier = $client ? panier_nombre($conn, $client['id']) : 0;
    $rayons = catalogue_rayons($conn);
    // Rayon actif : celui de la catégorie affichée (categorie.php?c=…), qu'elle soit un rayon ou un sous-rayon.
    $slug = is_string($_GET['c'] ?? null) ? $_GET['c'] : '';
    $rayon_actif = '';
    foreach ($rayons as $r) {
        if ($r['slug'] === $slug || in_array($slug, array_column($r['enfants'], 'slug'), true)) $rayon_actif = $r['slug'];
    }
    $recherche = is_string($_GET['q'] ?? null) ? mb_substr($_GET['q'], 0, 80) : '';
    $annonces = ['Paiement Mobile Money accepté', 'Livraison à Douala et Yaoundé', 'Nouveautés chaque semaine', 'Retours simples'];
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($titre) ?></title>
	<meta name="description" content="<?= e($description) ?>">
	<meta name="csrf" content="<?= e(csrf_jeton()) ?>">
	<meta name="theme-color" content="#0A1F44">
	<link rel="icon" href="assets/images/fav.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
	<link rel="stylesheet" href="assets/css/theme.css">
	<script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($o['classe'] ?? '') ?>" data-connecte="<?= $client ? '1' : '0' ?>">
	<a class="evitement" href="#contenu">Aller au contenu</a>

	<div class="annonces" aria-label="Nos engagements">
		<div class="annonces__piste">
			<?php for ($k = 0; $k < 4; $k++): foreach ($annonces as $a): ?>
				<span<?= $k > 0 ? ' aria-hidden="true"' : '' ?>><?= e($a) ?><span class="annonces__etoile" aria-hidden="true">✦</span></span>
			<?php endforeach; endfor; ?>
		</div>
	</div>

	<header class="entete" id="entete">
		<div class="entete__ligne">
			<a href="index.php" class="logo" aria-label="Volta, accueil"><span class="logo__marque" aria-hidden="true">V</span>Volta</a>

			<form class="recherche" id="form-recherche" action="categorie.php" method="get" role="search">
				<label for="recherche-rayon" class="visuellement-cache">Rayon</label>
				<span class="recherche__rayon">
					<select id="recherche-rayon" name="c">
						<option value="">Toutes catégories</option>
						<?php foreach ($rayons as $r): ?>
						<option value="<?= e($r['slug']) ?>"<?= $rayon_actif === $r['slug'] ? ' selected' : '' ?>><?= e($r['nom']) ?></option>
						<?php endforeach; ?>
					</select>
					<?= icone('chevron', 16) ?>
				</span>
				<label for="q" class="visuellement-cache">Rechercher un appareil</label>
				<input type="search" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher un produit, une marque…" autocomplete="off">
				<button type="submit" class="recherche__bouton" aria-label="Lancer la recherche"><?= icone('recherche', 18) ?></button>
			</form>

			<div class="entete__actions">
				<div class="compte">
					<button type="button" class="entete__lien" id="ouvrir-compte" aria-expanded="false" aria-controls="panneau-compte">
						<?= icone('compte') ?><span class="entete__texte"><?= $client ? e($client['prenom']) : 'Se connecter' ?></span>
					</button>
					<?php if ($client): ?>
					<div class="panneau-compte" id="panneau-compte" hidden>
						<p class="panneau-compte__titre">Bonjour, <?= e($client['prenom']) ?></p>
						<a href="panier.php" class="panneau-compte__lien">Mon panier</a>
						<a href="commandes.php" class="panneau-compte__lien">Mes commandes</a>
						<button type="button" class="panneau-compte__lien" id="deconnexion">Se déconnecter</button>
					</div>
					<?php else: ?>
					<form class="panneau-compte" id="panneau-compte" hidden>
						<p class="panneau-compte__titre">Espace client</p>
						<label for="email">E-mail</label>
						<input type="email" id="email" name="email" autocomplete="email" required>
						<label for="password">Mot de passe</label>
						<input type="password" id="password" name="password" autocomplete="current-password" required>
						<p class="panneau-compte__erreur" id="erreur-connexion" role="alert"></p>
						<button type="submit" class="bouton bouton--plein">Se connecter</button>
						<a href="inscription.php" class="panneau-compte__creer">Pas encore de compte ? <strong>Créer un compte</strong></a>
					</form>
					<?php endif; ?>
				</div>
				<a href="index.php?vue=favoris#catalogue" class="entete__favoris" id="lien-favoris" aria-label="Favoris"><?= icone('coeur') ?></a>
				<a href="panier.php" class="panier-entete">
					<?= icone('panier') ?><span class="entete__texte">Panier</span>
					<span class="panier-entete__pastille"><span class="panier-entete__onde" aria-hidden="true"></span><span class="panier-entete__nb" id="nb-panier"><?= (int) $nb_panier ?></span></span>
				</a>
			</div>
		</div>

		<nav class="rayons" aria-label="Rayons">
			<?php foreach ($rayons as $r): ?>
			<a href="categorie.php?c=<?= e(rawurlencode($r['slug'])) ?>" class="rayons__lien<?= $rayon_actif === $r['slug'] ? ' est-actif' : '' ?>"<?= $rayon_actif === $r['slug'] ? ' aria-current="page"' : '' ?>><?= e($r['nom']) ?></a>
			<?php endforeach; ?>
		</nav>
	</header>

	<main id="contenu">
<?php
}

function page_fin(array $scripts = []) {
    ?>
	</main>


	<div class="toast" id="toast" role="status" aria-live="polite"><span class="toast__icone"><?= icone('coche', 18) ?></span><span id="toast-texte"></span></div>

	<script src="assets/js/commun.js"></script>
<?php foreach ($scripts as $s): ?>
	<script src="<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
