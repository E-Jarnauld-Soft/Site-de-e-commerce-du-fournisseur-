<?php
// Gabarit commun à toutes les pages : <head>, en-tête, pied de page.
// Usage :
//   page_debut(['titre' => 'Mon panier', 'classe' => 'page-interieure']);
//   ... contenu ...
//   page_fin(['assets/js/panier.js']);
require_once __DIR__ . '/../dbconnect.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/panier.php';

function e($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function page_debut(array $o = []) {
    global $conn;
    $titre = isset($o['titre']) ? $o['titre'] . ' — Volta' : 'Volta — High-tech neuf et reconditionné';
    $description = $o['description'] ?? 'Volta : smartphones, ordinateurs, audio, TV et gaming, neufs ou reconditionnés et garantis. Livraison rapide, paiement Mobile Money.';
    $client = client_connecte();
    $nb_panier = $client ? panier_nombre($conn, $client['id']) : 0;
    $accueil = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
    $ancre = $accueil ? '' : 'index.php';
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($titre) ?></title>
	<meta name="description" content="<?= e($description) ?>">
	<meta name="csrf" content="<?= e(csrf_jeton()) ?>">
	<meta name="theme-color" content="#F7F3EC">
	<link rel="icon" href="assets/images/fav.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,400;0,9..144,500;1,9..144,300;1,9..144,400&family=Inter:wght@400;500;600&display=swap">
	<link rel="stylesheet" href="assets/css/theme.css">
	<script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($o['classe'] ?? '') ?>" data-connecte="<?= $client ? '1' : '0' ?>">
	<a class="evitement" href="#contenu">Aller au contenu</a>
	<div class="curseur" aria-hidden="true"></div>

	<header class="entete" id="entete">
		<nav class="entete__nav" aria-label="Navigation principale">
			<a href="<?= $ancre ?>#catalogue" class="lien-nav">Boutique</a>
			<a href="<?= $ancre ?>#univers" class="lien-nav">Rayons</a>
			<a href="<?= $ancre ?>#services" class="lien-nav">Garanties</a>
		</nav>
		<a href="index.php" class="logo" aria-label="Volta, accueil">VOLTA</a>
		<div class="entete__actions">
			<a href="index.php#catalogue" class="bouton-icone" id="ouvrir-recherche" aria-label="Rechercher">
				<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
			</a>
			<div class="compte">
				<button type="button" class="bouton-icone" id="ouvrir-compte" aria-label="Mon compte" aria-expanded="false" aria-controls="panneau-compte">
					<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
					<?php if ($client): ?><span class="compte__prenom"><?= e($client['prenom']) ?></span><?php endif; ?>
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
					<button type="submit" class="bouton-or bouton-or--plein">Se connecter</button>
					<a href="inscription.php" class="lien-souligne">Créer un compte</a>
				</form>
				<?php endif; ?>
			</div>
			<a href="panier.php" class="lien-panier">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>
				Panier <span class="lien-panier__nb" id="nb-panier"><?= (int) $nb_panier ?></span>
			</a>
		</div>
	</header>

	<main id="contenu">
<?php
}

function page_fin(array $scripts = []) {
    ?>
	</main>

	<footer class="pied">
		<a href="index.php" class="logo">VOLTA</a>
		<nav class="pied__liens" aria-label="Liens du pied de page">
			<a href="index.php#catalogue" class="lien-souligne">Boutique</a>
			<?php if (client_connecte()): ?>
			<a href="commandes.php" class="lien-souligne">Mes commandes</a>
			<?php else: ?>
			<a href="inscription.php" class="lien-souligne">Créer un compte</a>
			<?php endif; ?>
			<a href="panier.php" class="lien-souligne">Panier</a>
		</nav>
		<p class="pied__copie">© <?= date('Y') ?> Volta. Tous droits réservés.</p>
	</footer>

	<div class="toast" id="toast" role="status" aria-live="polite"></div>

	<script src="assets/js/commun.js"></script>
<?php foreach ($scripts as $s): ?>
	<script src="<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
