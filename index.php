<?php
	// Accueil (écran 1 de la maquette « place de marché ») : carrousel, tuiles, ronds de catégories,
	// Super deals avec compte à rebours, une rangée par rayon, bannières, marques, « Pour vous ».
	// Les cartes produits sont dessinées par assets/js/accueil.js à partir de #donnees-accueil.
	require 'includes/gabarit.php';
	require_once 'includes/accueil.php';

	$deals = accueil_super_deals($conn, 5);
	$rangees = accueil_rangees($conn, 5);
	$smartphones = catalogue_categorie_par_slug($conn, 'smartphones');
	$prix_min = $smartphones ? (int) (catalogue_requete($conn, 'SELECT MIN(product_price) AS m FROM products WHERE product_cat IN (' . implode(',', array_map('intval', $smartphones['ids'])) . ')', '', [])[0]['m'] ?? 0) : 0;
	$donnees = ['deals' => $deals, 'rangees' => $rangees, 'maintenant' => time()];
	$img = fn($chemin) => 'assets/prod_images/' . $chemin;
	page_debut(['classe' => 'page-accueil']);
?>
		<h1 class="visuellement-cache">JU TECH SARL, votre boutique en ligne au Cameroun</h1>
		<section class="accueil-haut" aria-label="À la une">
			<div class="carrousel" role="region" aria-roledescription="carrousel" aria-label="Offres du moment" data-carrousel>
				<?php foreach (VOLTA_BANNIERES as $i => $b): ?>
				<div class="carrousel__diapo carrousel__diapo--<?= e($b['fond']) ?><?= $i === 0 ? ' est-active' : '' ?>" role="group" aria-roledescription="diapositive" aria-label="<?= $i + 1 ?> sur <?= count(VOLTA_BANNIERES) ?>"<?= $i ? ' aria-hidden="true" inert' : '' ?>>
					<span class="carrousel__rond" aria-hidden="true"></span>
					<div class="carrousel__texte">
						<span class="etiquette-promo"><?= e($b['tag']) ?></span>
						<p class="carrousel__titre"><?= e($b['titre']) ?></p>
						<p class="carrousel__intro"><?= e($b['texte']) ?></p>
						<a href="<?= e($b['lien']) ?>" class="bouton-orange"><?= e($b['bouton']) ?> <?= icone('fleche', 17) ?></a>
					</div>
					<?php foreach ($b['images'] as $k => $im): ?>
					<img class="carrousel__image carrousel__image--<?= $k + 1 ?>" src="<?= e($img($im)) ?>" alt="" loading="<?= $i ? 'lazy' : 'eager' ?>">
					<?php endforeach; ?>
				</div>
				<?php endforeach; ?>
				<button type="button" class="carrousel__fleche carrousel__fleche--g" data-carrousel-precedent aria-label="Bannière précédente"><?= icone('chevron-g', 20) ?></button>
				<button type="button" class="carrousel__fleche carrousel__fleche--d" data-carrousel-suivant aria-label="Bannière suivante"><?= icone('chevron-d', 20) ?></button>
				<button type="button" class="carrousel__pause" data-carrousel-pause aria-pressed="false" aria-label="Mettre en pause le défilement"><span class="carrousel__pause-barres" aria-hidden="true"></span></button>
				<div class="carrousel__points">
					<?php foreach (VOLTA_BANNIERES as $i => $b): ?>
					<button type="button" data-carrousel-point="<?= $i ?>" aria-label="Bannière <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="tuiles">
				<a href="categorie.php?c=smartphones" class="tuile tuile--peche">
					<span><b>Smartphones</b><span class="tuile__accroche"><?= $prix_min ? 'dès ' . e(prix_fcfa($prix_min)) : 'Toutes les marques' ?></span></span>
					<span class="tuile__lien">Voir <?= icone('fleche', 15) ?></span>
					<img src="<?= e($img('illustrations/spark-20.svg')) ?>" alt="">
				</a>
				<a href="categorie.php?prix_min=50000" class="tuile tuile--pale">
					<span><b>Payez en 3 fois</b><span class="tuile__accroche">sans frais dès 50&nbsp;000&nbsp;FCFA</span></span>
					<span class="tuile__lien">Voir les produits <?= icone('fleche', 15) ?></span>
					<img src="<?= e($img('illustrations/tv-43-crystal.svg')) ?>" alt="">
				</a>
			</div>
		</section>

		<nav class="ronds" aria-label="Catégories populaires">
			<?php foreach (accueil_categories($conn) as $c): ?>
			<a href="categorie.php?c=<?= e(rawurlencode($c['slug'])) ?>" class="rond"><span class="rond__image"><img src="<?= e($c['image']) ?>" alt="" loading="lazy"></span><?= e($c['nom']) ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ($deals): ?>
		<section class="section-accueil" id="deals" aria-labelledby="titre-deals">
			<div class="section-accueil__tete">
				<h2 id="titre-deals">Super deals <span class="etiquette-fin"><?= icone('horloge', 14) ?> <span id="compte-a-rebours">Fin bientôt</span></span></h2>
			</div>
			<div class="rangee-produits" id="rangee-deals"></div>
		</section>
		<?php endif; ?>

		<div id="rangees-rayons"></div>

		<section class="bannieres" aria-label="Sélections">
			<a href="categorie.php?c=cuisson" class="banniere banniere--orange">
				<b>Tout pour la cuisine</b><span>Cuisinières, blenders, micro-ondes</span><span class="banniere__bouton">Découvrir</span>
				<img class="banniere__img1" src="<?= e($img('illustrations/cuisiniere.svg')) ?>" alt="" loading="lazy"><img class="banniere__img2" src="<?= e($img('illustrations/mixeur.svg')) ?>" alt="" loading="lazy">
			</a>
			<a href="categorie.php?c=electronique" class="banniere banniere--nuit">
				<b>Le son et l'image</b><span>TV 4K, enceintes, casques</span><span class="banniere__bouton banniere__bouton--orange">Découvrir</span>
				<img class="banniere__img1" src="<?= e($img('illustrations/tv-43-crystal.svg')) ?>" alt="" loading="lazy"><img class="banniere__img2" src="<?= e($img('illustrations/flip-6.svg')) ?>" alt="" loading="lazy">
			</a>
		</section>

		<section class="section-accueil" aria-labelledby="titre-marques">
			<div class="section-accueil__tete"><h2 id="titre-marques">Nos marques</h2></div>
			<div class="marques">
				<?php foreach (array_slice(accueil_marques($conn), 0, 8) as $m): ?>
				<a href="categorie.php?marque%5B%5D=<?= (int) $m['id'] ?>"><?= e($m['nom']) ?></a>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="section-accueil catalogue" id="catalogue" aria-labelledby="titre-catalogue">
			<div class="section-accueil__tete">
				<div>
					<h2 id="titre-catalogue">Pour vous</h2>
					<p class="section-accueil__sous-titre" id="sous-titre-catalogue" aria-live="polite">Les produits que nos clients commandent le plus</p>
				</div>
				<a href="index.php?vue=tout#catalogue" id="lien-tout" data-vue="tout">Tout voir <?= icone('chevron-d', 16) ?></a>
			</div>
			<div class="grille" id="grille"></div>
		</section>
		<script type="application/json" id="donnees-accueil"><?= json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php page_fin(['assets/js/accueil.js']); ?>
