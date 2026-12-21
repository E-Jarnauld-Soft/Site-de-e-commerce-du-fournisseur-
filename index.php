<?php
	// Accueil, pour les visiteurs comme pour les clients connectés.
	require 'includes/gabarit.php';

	$produits   = catalogue_tous($conn);
	$categories = catalogue_categories($conn);
	$marques    = catalogue_marques($conn);

	foreach ($categories as &$cat) {
		$cat['total'] = catalogue_produits($conn, ['cat' => $cat['id']])['total'];
	}
	unset($cat);

	// Mur 3D du hero : 4 colonnes, chacune avec ses produits + une tuile « univers ».
	$colonnes = [[], [], [], []];
	foreach ($produits as $i => $p) {
		$colonnes[$i % 4][] = ['type' => 'produit', 'p' => $p];
	}
	foreach ($colonnes as $c => &$col) {
		$cat = $categories[$c % count($categories)];
		array_splice($col, ($c % 3) + 1, 0, [['type' => 'univers', 'nom' => $cat['nom'], 'num' => $c + 1]]);
	}
	unset($col);
	page_debut();
?>
		<!-- ═════════ Hero : le mur 3D ═════════ -->
		<section class="hero" id="hero" aria-labelledby="titre-hero">
			<div class="mur" aria-hidden="true">
				<div class="mur__inclinaison" id="mur-inclinaison">
					<div class="mur__matrice">
						<?php foreach ($colonnes as $c => $col): ?>
						<div class="mur__colonne">
							<div class="mur__piste<?= $c % 2 ? ' mur__piste--inverse' : '' ?>" style="--duree: <?= [46, 38, 54, 42][$c] ?>s">
								<?php for ($copie = 0; $copie < 2; $copie++): foreach ($col as $tuile): ?>
									<?php if ($tuile['type'] === 'produit'): $p = $tuile['p']; ?>
									<div class="tuile">
										<div class="tuile__visuel"><img src="<?= e($p['image']) ?>" alt="" loading="lazy"></div>
										<div class="tuile__legende">
											<span class="tuile__nom"><?= e($p['titre']) ?></span>
											<span class="tuile__prix"><?= e($p['prix_texte']) ?></span>
										</div>
									</div>
									<?php else: ?>
									<div class="tuile tuile--univers">
										<span class="tuile__num">N° 0<?= (int) $tuile['num'] ?></span>
										<span class="tuile__univers"><?= e($tuile['nom']) ?></span>
										<span class="tuile__filet"></span>
									</div>
									<?php endif; ?>
								<?php endforeach; endfor; ?>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="hero__voile" aria-hidden="true"></div>
			<div class="hero__lueur" aria-hidden="true"></div>

			<div class="hero__contenu">
				<p class="surtitre entree" style="--d: .25s"><span class="surtitre__trait"></span>Nouveautés <?= date('Y') + 1 ?> · Garantie 12 mois</p>
				<h1 class="hero__titre" id="titre-hero">
					<span class="ligne"><span style="--d: .35s">La tech</span></span>
					<span class="ligne"><span style="--d: .5s">qui vous suit,</span></span>
					<span class="ligne"><span style="--d: .65s"><em>garantie.</em></span></span>
				</h1>
				<p class="hero__texte entree" style="--d: .9s">Smartphones, ordinateurs, audio, TV et gaming : chaque appareil est testé avant de partir chez vous. Parcourez nos <?= count($categories) ?> rayons, en neuf ou en reconditionné.</p>
				<div class="hero__actions entree" style="--d: 1.05s">
					<a href="#catalogue" class="bouton-or">Voir les appareils
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
					</a>
					<?php if (!client_connecte()): ?><a href="inscription.php" class="lien-souligne">Créer un compte</a><?php else: ?><a href="panier.php" class="lien-souligne">Mon panier</a><?php endif; ?>
				</div>
				<dl class="chiffres entree" style="--d: 1.25s">
					<div><dt>Appareils en stock</dt><dd><?= str_pad(count($produits), 2, '0', STR_PAD_LEFT) ?></dd></div>
					<div><dt>Rayons</dt><dd><?= str_pad(count($categories), 2, '0', STR_PAD_LEFT) ?></dd></div>
					<div><dt>Marques</dt><dd><?= str_pad(count($marques), 2, '0', STR_PAD_LEFT) ?></dd></div>
				</dl>
			</div>

			<a href="#univers" class="defiler entree" style="--d: 1.8s"><span class="defiler__trait"><span></span></span>Défiler</a>
			<p class="indice-mur entree" style="--d: 2.4s" aria-hidden="true">
				<svg viewBox="0 0 24 24"><path d="M9 5v14M15 5v14"/></svg>Survolez le mur pour l'arrêter
			</p>
		</section>

		<!-- ═════════ Bandeau défilant ═════════ -->
		<div class="bandeau" aria-hidden="true">
			<div class="bandeau__piste">
				<?php for ($k = 0; $k < 4; $k++): foreach ($categories as $cat): ?>
					<span><?= e($cat['nom']) ?></span><span class="bandeau__etoile">✦</span>
				<?php endforeach; endfor; ?>
			</div>
		</div>

		<!-- ═════════ Rayons ═════════ -->
		<section class="univers" id="univers" aria-labelledby="titre-univers">
			<div class="section-tete reveal">
				<p class="surtitre"><span class="surtitre__trait"></span>Nos rayons</p>
				<h2 class="titre-section" id="titre-univers">Toute la tech, <em>rayon par rayon.</em></h2>
			</div>
			<ol class="univers__liste">
				<?php foreach ($categories as $i => $cat): ?>
				<li class="reveal" style="--i: <?= $i ?>">
					<button type="button" class="univers__lien" data-filtre-cat="<?= (int) $cat['id'] ?>">
						<span class="univers__num">N° 0<?= $i + 1 ?></span>
						<span class="univers__nom"><?= e($cat['nom']) ?></span>
						<span class="univers__total"><?= (int) $cat['total'] ?> appareil<?= $cat['total'] > 1 ? 's' : '' ?></span>
						<svg class="univers__fleche" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
					</button>
				</li>
				<?php endforeach; ?>
			</ol>
		</section>

		<!-- ═════════ Catalogue ═════════ -->
		<section class="galerie" id="catalogue" aria-labelledby="titre-galerie">
			<div class="galerie__tete reveal">
				<div>
					<p class="surtitre"><span class="surtitre__trait"></span>La boutique</p>
					<h2 class="titre-section" id="titre-galerie">Tous nos <em>appareils</em></h2>
				</div>
				<form class="recherche" id="form-recherche" role="search">
					<label for="q" class="visuellement-cache">Rechercher un appareil</label>
					<input type="search" id="q" name="q" placeholder="iPhone, casque, TV 4K, Samsung…" autocomplete="off">
					<button type="submit" aria-label="Lancer la recherche">
						<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
					</button>
				</form>
			</div>

			<div class="galerie__corps">
				<aside class="filtres reveal" aria-label="Filtres">
					<h3 class="filtres__titre">Rayons</h3>
					<ul class="filtres__liste" id="filtres-cat">
						<li><button type="button" class="filtre est-actif" data-cat="" aria-pressed="true">Tout voir</button></li>
						<?php foreach ($categories as $cat): ?>
						<li><button type="button" class="filtre" data-cat="<?= (int) $cat['id'] ?>" aria-pressed="false"><?= e($cat['nom']) ?></button></li>
						<?php endforeach; ?>
					</ul>
					<h3 class="filtres__titre">Marques</h3>
					<ul class="filtres__liste filtres__liste--marques" id="filtres-marque">
						<li><button type="button" class="filtre est-actif" data-brand="" aria-pressed="true">Toutes</button></li>
						<?php foreach ($marques as $m): ?>
						<li><button type="button" class="filtre" data-brand="<?= (int) $m['id'] ?>" aria-pressed="false"><?= e($m['nom']) ?></button></li>
						<?php endforeach; ?>
					</ul>
				</aside>

				<div class="galerie__liste">
					<div class="galerie__barre">
						<p class="galerie__resultat" id="resultat" aria-live="polite"></p>
						<div class="tri">
							<label for="tri">Trier par</label>
							<select id="tri">
								<option value="">Sélection</option>
								<option value="price_asc">Prix croissant</option>
								<option value="price_desc">Prix décroissant</option>
								<option value="pop">Popularité</option>
							</select>
						</div>
					</div>
					<div class="grille" id="grille"></div>
					<nav class="pagination" id="pagination" aria-label="Pages du catalogue"></nav>
				</div>
			</div>
		</section>

		<!-- ═════════ Services ═════════ -->
		<section class="services" id="services" aria-labelledby="titre-services">
			<div class="section-tete reveal">
				<p class="surtitre"><span class="surtitre__trait"></span>Nos garanties</p>
				<h2 class="titre-section" id="titre-services">Acheter de la tech, <em>l'esprit tranquille.</em></h2>
			</div>
			<div class="services__grille">
				<article class="service reveal" style="--i: 0">
					<span class="service__num">01</span>
					<h3>Garantie 12 mois</h3>
					<p>Neuf ou reconditionné, chaque appareil est testé avant l'envoi et garanti un an, pièces et main-d'œuvre.</p>
				</article>
				<article class="service reveal" style="--i: 1">
					<span class="service__num">02</span>
					<h3>Livraison en 24 h</h3>
					<p>À Douala et Yaoundé, livraison sous 24 h. Partout au Cameroun en 48 à 72 h, avec suivi.</p>
				</article>
				<article class="service reveal" style="--i: 2">
					<span class="service__num">03</span>
					<h3>Paiement Mobile Money</h3>
					<p>Orange Money, MTN MoMo ou paiement à la livraison : vous payez comme vous préférez.</p>
				</article>
			</div>
		</section>
	<!-- Aperçu produit -->
	<dialog class="apercu" id="apercu" aria-labelledby="apercu-titre">
		<button type="button" class="apercu__fermer" id="apercu-fermer" aria-label="Fermer l'aperçu">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
		</button>
		<div class="apercu__visuel"><img id="apercu-image" src="" alt=""></div>
		<div class="apercu__infos">
			<p class="surtitre" id="apercu-cat"></p>
			<h2 class="apercu__titre" id="apercu-titre"></h2>
			<p class="apercu__marque" id="apercu-marque"></p>
			<p class="apercu__desc" id="apercu-desc"></p>
			<p class="apercu__prix" id="apercu-prix"></p>
			<button type="button" class="bouton-or" id="apercu-ajout">Ajouter au panier
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>
			</button>
		</div>
	</dialog>

<?php page_fin(['assets/js/accueil.js']); ?>
