<?php
	// Accueil, fidèle à la maquette du thème 3 : hero, garanties, meilleures ventes.
	require 'includes/gabarit.php';

	const PRODUIT_VEDETTE = 11; // MacBook Air M1 : à changer pour mettre un autre appareil à la une

	$vedette = catalogue_produit($conn, PRODUIT_VEDETTE) ?? (catalogue_tous($conn)[0] ?? null);
	$titre = ['Faites', 'vos', 'achats', 'en', 'toute', 'confiance.'];
	page_debut();
?>
		<section class="hero" aria-labelledby="titre-hero">
			<div class="hero__texte">
				<p class="pastille entree" style="--d: .1s"><span class="pastille__point" aria-hidden="true"></span>Nouveau sur Volta</p>
				<h1 class="hero__titre" id="titre-hero">
					<?php foreach ($titre as $i => $mot): ?>
					<span class="mot" style="--d: <?= number_format(.25 + $i * .08, 2, '.', '') ?>s"><?= $i === count($titre) - 1 ? '<span class="surligne">' . e($mot) . '</span>' : e($mot) ?></span>
					<?php endforeach; ?>
				</h1>
				<p class="hero__intro entree" style="--d: .8s">Livraison suivie, retours simples et paiement protégé. Tout ce qu'il faut pour acheter l'esprit tranquille.</p>
				<div class="hero__actions entree" style="--d: 1s">
					<a href="index.php?vue=tout#catalogue" class="bouton bouton--brillant" data-vue="tout">Découvrir la boutique <?= icone('fleche', 18) ?></a>
					<a href="index.php?vue=nouveautes#catalogue" class="bouton bouton--secondaire" data-vue="nouveautes">Voir les nouveautés</a>
				</div>
			</div>

			<?php if ($vedette): ?>
			<div class="vitrine entree" style="--d: .4s">
				<span class="vitrine__bulle vitrine__bulle--a" aria-hidden="true"></span>
				<span class="vitrine__bulle vitrine__bulle--b" aria-hidden="true"></span>
				<div class="vitrine__centre">
					<span class="vitrine__cercle" aria-hidden="true"></span>
					<div class="vitrine__produit flotte"><img src="<?= e($vedette['image']) ?>" alt="<?= e($vedette['titre']) ?>"></div>
				</div>
				<p class="vitrine__etiquette flotte-2"><span>À la une</span><strong><?= e($vedette['titre']) ?></strong></p>
				<p class="vitrine__prix flotte-3"><?= e($vedette['prix_texte']) ?></p>
				<span class="vitrine__icone vitrine__icone--haut flotte-2" aria-hidden="true"><?= icone('coeur') ?></span>
				<span class="vitrine__icone vitrine__icone--bas flotte-3" aria-hidden="true"><?= icone('camion') ?></span>
			</div>
			<?php endif; ?>
		</section>

		<section class="garanties entree" style="--d: .9s" aria-label="Nos garanties">
			<div class="garantie">
				<span class="garantie__icone"><?= icone('camion', 22) ?></span>
				<p><strong>Livraison suivie</strong><span>Suivez votre colis jusqu'à votre porte</span></p>
			</div>
			<div class="garantie">
				<span class="garantie__icone"><?= icone('bouclier', 22) ?></span>
				<p><strong>Paiement sécurisé</strong><span>Mobile Money ou à la livraison</span></p>
			</div>
			<div class="garantie">
				<span class="garantie__icone"><?= icone('retour', 22) ?></span>
				<p><strong>Retours simples</strong><span>Un formulaire, un remboursement</span></p>
			</div>
		</section>

		<section class="catalogue" id="catalogue" aria-labelledby="titre-catalogue">
			<div class="section-tete">
				<div class="section-tete__textes">
					<h2 class="titre-section" id="titre-catalogue">Meilleures ventes</h2>
					<p class="section-tete__sous-titre" id="sous-titre-catalogue" aria-live="polite">Les produits que nos clients commandent le plus</p>
				</div>
				<a href="index.php?vue=tout#catalogue" class="lien-tout" id="lien-tout" data-vue="tout">Tout voir <?= icone('fleche', 16) ?></a>
			</div>
			<div class="grille" id="grille"></div>
		</section>

<?php page_fin(['assets/js/accueil.js']); ?>
