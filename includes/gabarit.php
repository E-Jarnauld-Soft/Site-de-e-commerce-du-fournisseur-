<?php
// Gabarit commun à toutes les pages, fidèle à la maquette du thème 3 :
// bandeau, en-tête avec recherche, barre des rayons, volet catalogue, pied de page, barre du bas (téléphone).
// Usage :
//   page_debut(['titre' => 'Mon panier', 'classe' => 'page-interieure']);
//   ... contenu ...
//   page_fin(['assets/js/panier.js']);
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/panier.php';
require_once __DIR__ . '/commande.php';
require_once __DIR__ . '/config.php';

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
        'micro'     => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'maison'    => '<path d="M3 11 12 4l9 7M5 10v10h14V10"/>',
        'grille'    => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
        'colis'     => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>',
        'cadeau'    => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8S10 3 7.5 4.5 9 8 12 8zm0 0s2-5 4.5-3.5S15 8 12 8z"/>',
        'horloge'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chevron-d' => '<path d="m9 6 6 6-6 6"/>',
        'chevron-g' => '<path d="m15 6-6 6 6 6"/>',
    ];
    return '<svg width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" aria-hidden="true">' . $traces[$nom] . '</svg>';
}

function page_debut(array $o = []) {
    global $conn;
    $titre = isset($o['titre']) ? $o['titre'] . ' — JU TECH' : 'JU TECH SARL — Votre boutique en ligne au Cameroun';
    $description = $o['description'] ?? 'JU TECH SARL : téléphones, électroménager, informatique, maison, beauté et mode. Livraison rapide, paiement Mobile Money.';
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
    $whatsapp = volta_lien_contact();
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
	<link rel="icon" href="assets/img/logo/jutech-icone.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
	<link rel="stylesheet" href="assets/css/theme.css">
	<script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($o['classe'] ?? '') ?>" data-connecte="<?= $client ? '1' : '0' ?>">
	<a class="evitement" href="#contenu">Aller au contenu</a>

	<div class="bandeau">
		<div class="boite bandeau__ligne">
			<span class="bandeau__large">Livraison à Douala, Yaoundé et dans 10 villes du Cameroun</span>
			<span class="bandeau__court">Livraison offerte dès 50 000 FCFA · Paiement à la livraison</span>
			<nav class="bandeau__liens" aria-label="Aide">
				<a href="commandes.php"><?= icone('colis', 14) ?> Suivre ma commande</a>
				<?php if ($whatsapp): ?><a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><b>WhatsApp : <?= e(volta_numero_lisible()) ?></b></a><?php endif; ?>
			</nav>
		</div>
	</div>

	<header class="entete" id="entete">
		<div class="boite entete__ligne">
			<button type="button" class="icone-bouton entete__menu" data-ouvrir-menu aria-controls="menu-catalogue" aria-expanded="false" aria-label="Ouvrir le catalogue"><?= icone('menu', 24) ?></button>
			<a href="index.php" class="logo" aria-label="JU TECH SARL, accueil"><img class="logo__image" src="assets/img/logo/jutech-logo.png" alt="JU TECH SARL" width="136" height="90"></a>

			<form class="recherche" id="form-recherche" action="categorie.php" method="get" role="search">
				<label for="q" class="visuellement-cache">Rechercher un produit ou une marque</label>
				<input type="search" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Que cherchez-vous ? Un produit, une marque…" autocomplete="off">
				<button type="button" class="recherche__micro" id="micro" aria-label="Rechercher à la voix" hidden><?= icone('micro', 19) ?></button>
				<button type="submit" class="recherche__bouton" aria-label="Lancer la recherche"><?= icone('recherche', 17) ?><span>Rechercher</span></button>
			</form>

			<div class="entete__actions">
				<div class="compte">
					<button type="button" class="compte__bouton" id="ouvrir-compte" aria-expanded="false" aria-controls="panneau-compte" aria-label="<?= $client ? 'Mon compte' : 'Se connecter' ?>">
						<?= icone('compte', 24) ?><span class="compte__texte"><small>Bonjour<?= $client ? ', ' . e($client['prenom']) : '' ?></small><b><?= $client ? 'Mon compte' : 'Se connecter' ?></b></span><?= icone('chevron', 16) ?>
					</button>
					<?php if ($client): ?>
					<div class="panneau-compte" id="panneau-compte" hidden>
						<p class="panneau-compte__titre">Bonjour, <?= e($client['prenom']) ?></p>
						<a href="panier.php" class="panneau-compte__lien">Mon panier</a>
						<a href="commandes.php" class="panneau-compte__lien">Mes commandes</a>
						<?php if (est_admin($conn, $client['id'])): ?><a href="admin-commandes.php" class="panneau-compte__lien">Administration des commandes</a><?php endif; ?>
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
				<a href="index.php?vue=favoris#catalogue" class="icone-bouton entete__favoris" id="lien-favoris" aria-label="Mes favoris"><?= icone('coeur', 23) ?></a>
				<a href="panier.php" class="icone-bouton panier-entete" aria-label="Mon panier">
					<?= icone('panier', 24) ?><span class="pastille-nb" id="nb-panier" data-nb-panier><?= (int) $nb_panier ?></span>
				</a>
			</div>
		</div>

		<nav class="barre-rayons" aria-label="Rayons">
			<div class="boite barre-rayons__ligne">
				<button type="button" class="barre-rayons__tout" data-ouvrir-menu aria-controls="menu-catalogue" aria-expanded="false"><?= icone('menu', 19) ?>Tout le catalogue</button>
				<?php foreach ($rayons as $r): ?>
				<a href="categorie.php?c=<?= e(rawurlencode($r['slug'])) ?>" class="barre-rayons__lien<?= $rayon_actif === $r['slug'] ? ' est-actif' : '' ?>"<?= $rayon_actif === $r['slug'] ? ' aria-current="page"' : '' ?>><?= e($r['nom']) ?></a>
				<?php endforeach; ?>
			</div>
		</nav>
		<p class="promo"><?= icone('cadeau', 14) ?> Livraison offerte dès 50 000 FCFA d'achat · Paiement à la livraison ou par Mobile Money · <a href="index.php#deals">J'en profite</a></p>
	</header>

	<div class="menu-volet" id="menu-catalogue" hidden>
		<div class="menu-volet__voile" data-fermer-menu></div>
		<aside class="menu-volet__panneau" role="dialog" aria-modal="true" aria-labelledby="menu-titre">
			<div class="menu-volet__tete">
				<span class="menu-volet__compte"><?= icone('compte', 24) ?><span><small>Bonjour<?= $client ? ', ' . e($client['prenom']) : '' ?></small><b><?= $client ? '<a href="commandes.php">Mon compte</a>' : '<a href="inscription.php">Créer un compte</a>' ?></b></span></span>
				<button type="button" class="icone-bouton" data-fermer-menu aria-label="Fermer le catalogue"><?= icone('croix', 22) ?></button>
			</div>
			<p class="menu-volet__titre" id="menu-titre">Catalogue</p>
			<div class="menu-volet__liste">
				<a href="index.php#deals" class="menu-volet__lien menu-volet__lien--orange">Super deals</a>
				<a href="index.php?vue=nouveautes#catalogue" class="menu-volet__lien menu-volet__lien--orange">Nouveautés</a>
				<?php foreach ($rayons as $r): ?>
				<details<?= $rayon_actif === $r['slug'] ? ' open' : '' ?>>
					<summary class="menu-volet__lien"><?= e($r['nom']) ?><?= icone('chevron', 18) ?></summary>
					<div class="menu-volet__sous">
						<?php foreach ($r['enfants'] as $s): ?>
						<a href="categorie.php?c=<?= e(rawurlencode($s['slug'])) ?>"><?= e($s['nom']) ?></a>
						<?php endforeach; ?>
						<a href="categorie.php?c=<?= e(rawurlencode($r['slug'])) ?>" class="menu-volet__tout">Tout le rayon <?= e($r['nom']) ?> →</a>
					</div>
				</details>
				<?php endforeach; ?>
			</div>
			<div class="menu-volet__pied">
				<a href="commandes.php"><?= icone('colis', 18) ?> Suivre ma commande</a>
				<?php if ($whatsapp): ?><a href="<?= e($whatsapp) ?>" class="menu-volet__wa" target="_blank" rel="noopener"><?= icone('bulle', 18) ?> Discuter sur WhatsApp</a><?php endif; ?>
			</div>
		</aside>
	</div>

	<main id="contenu">
<?php
}

function page_fin(array $scripts = []) {
    global $conn;
    $client = client_connecte();
    $nb_panier = $client ? panier_nombre($conn, $client['id']) : 0;
    $whatsapp = volta_lien_contact();
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?>
	</main>

	<section class="garanties-bande" aria-label="Nos garanties">
		<div class="boite garanties-bande__grille">
			<p><span><?= icone('camion', 22) ?></span><b>Livraison en 48 h<small>À Douala et Yaoundé</small></b></p>
			<p><span><?= icone('bouclier', 22) ?></span><b>Paiement à la livraison<small>Ou Orange Money, MTN MoMo</small></b></p>
			<p><span><?= icone('retour', 22) ?></span><b>Retour sous 10 jours<small>Échange ou remboursement</small></b></p>
			<p><span><?= icone('bulle', 22) ?></span><b>Service client<small>WhatsApp, 7 jours sur 7</small></b></p>
		</div>
	</section>

	<footer class="pied">
		<div class="boite pied__grille">
			<div>
				<a href="index.php" class="logo logo--pied" aria-label="JU TECH SARL, accueil"><img class="logo__image" src="assets/img/logo/jutech-logo.png" alt="JU TECH SARL" width="136" height="90"></a>
				<p class="pied__texte">Électroménager, téléphones, électronique, maison, mode et beauté. Livrés chez vous, payés à la livraison.</p>
				<p class="paiements"><span class="paiements__om">Orange Money</span><span class="paiements__mtn">MTN MoMo</span><span>Espèces</span></p>
			</div>
			<div>
				<h2 class="pied__titre">Acheter chez JU TECH</h2>
				<a href="index.php#deals">Super deals</a>
				<a href="index.php?vue=nouveautes#catalogue">Nouveautés</a>
				<a href="categorie.php">Tout le catalogue</a>
				<a href="panier.php">Mon panier</a>
			</div>
			<div>
				<h2 class="pied__titre">Service client</h2>
				<a href="commandes.php">Suivre ma commande</a>
				<a href="inscription.php">Créer un compte</a>
				<span>Retours et remboursements sous 10 jours</span>
				<span>Acompte de 20 % au-delà de 150 000 FCFA</span>
			</div>
			<div>
				<h2 class="pied__titre">Nous joindre</h2>
				<?php if ($whatsapp): ?><a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icone('bulle', 14) ?> WhatsApp : <?= e(volta_numero_lisible()) ?></a><?php endif; ?>
				<span><?= icone('horloge', 14) ?> Lun – Sam, 8 h – 19 h</span>
				<span><?= icone('camion', 14) ?> Douala, Yaoundé et 10 villes</span>
			</div>
		</div>
		<p class="pied__bas">© <?= date('Y') ?> JU TECH SARL · Conditions générales de vente · Confidentialité</p>
	</footer>

	<?php if ($whatsapp): ?>
	<a href="<?= e($whatsapp) ?>" class="bulle-wa" target="_blank" rel="noopener" aria-label="Discuter sur WhatsApp"><?= icone('bulle', 28) ?></a>
	<?php endif; ?>

	<nav class="nav-bas" aria-label="Navigation principale">
		<a href="index.php"<?= $page === 'index.php' ? ' aria-current="page"' : '' ?>><?= icone('maison', 22) ?>Accueil</a>
		<button type="button" data-ouvrir-menu aria-controls="menu-catalogue" aria-expanded="false"><?= icone('grille', 22) ?>Catalogue</button>
		<a href="index.php?vue=favoris#catalogue"><?= icone('coeur', 22) ?>Favoris</a>
		<a href="panier.php"<?= $page === 'panier.php' ? ' aria-current="page"' : '' ?>><span class="nav-bas__icone"><?= icone('panier', 22) ?><span class="pastille-nb" data-nb-panier><?= (int) $nb_panier ?></span></span>Panier</a>
		<button type="button" data-ouvrir-compte><?= icone('compte', 22) ?>Compte</button>
	</nav>

	<div class="toast" id="toast" role="status" aria-live="polite"><span class="toast__icone"><?= icone('coche', 18) ?></span><span id="toast-texte"></span></div>

	<script src="assets/js/commun.js"></script>
<?php foreach ($scripts as $s): ?>
	<script src="<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
