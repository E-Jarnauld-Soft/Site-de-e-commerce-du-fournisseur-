<?php
	// Page catégorie (écran 4 de la maquette) : un rayon, un sous-rayon, ou une recherche.
	//   categorie.php?c=<slug>&q=…   (filtres, tri et page vivent aussi dans l'adresse)
	// Le cadre est rendu ici ; assets/js/categorie.js remplit filtres, grille et pagination.
	require 'includes/gabarit.php';

	$slug = is_string($_GET['c'] ?? null) ? mb_substr($_GET['c'], 0, 80) : '';
	$q = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 80)) : '';
	$categorie = $slug !== '' ? catalogue_categorie_par_slug($conn, $slug) : null;

	if ($slug !== '' && $categorie === null) {
		http_response_code(404);
		page_debut(['titre' => 'Catégorie introuvable', 'classe' => 'page-interieure']);
		?>
		<section class="page-cat page-cat--vide">
			<h1 class="titre-section">Catégorie introuvable</h1>
			<p>Cette catégorie n'existe pas ou n'est plus en ligne.</p>
			<a href="index.php" class="bouton">Retour à l'accueil</a>
		</section>
		<?php
		page_fin();
		exit;
	}

	// Sous-rayons à proposer : ceux du rayon de la catégorie affichée.
	$rayon = $categorie ? ($categorie['parent'] ?? $categorie) : null;
	$sous_rayons = [];
	if ($rayon) {
		foreach (catalogue_rayons($conn) as $r) {
			if ($r['id'] === $rayon['id']) $sous_rayons = $r['enfants'];
		}
	}

	if ($categorie) $titre = $q !== '' ? 'Résultats pour « ' . $q . ' » dans ' . $categorie['nom'] : $categorie['nom'];
	else $titre = $q !== '' ? 'Résultats pour « ' . $q . ' »' : 'Tous les produits';

	page_debut(['titre' => $titre, 'classe' => 'page-interieure']);
?>
		<section class="page-cat" aria-labelledby="titre-cat">
			<nav class="fil" aria-label="Fil d'Ariane">
				<a href="index.php">Accueil</a>
				<?php if ($categorie && $categorie['parent']): ?>
				<span aria-hidden="true">›</span><a href="categorie.php?c=<?= e(rawurlencode($categorie['parent']['slug'])) ?>"><?= e($categorie['parent']['nom']) ?></a>
				<?php endif; ?>
				<span aria-hidden="true">›</span><span aria-current="page"><?= e($categorie['nom'] ?? ($q !== '' ? 'Recherche' : 'Tous les produits')) ?></span>
			</nav>

			<div class="page-cat__tete">
				<h1 class="titre-section" id="titre-cat"><?= e($titre) ?></h1>
				<p class="page-cat__nb" id="cat-nb" aria-live="polite">&nbsp;</p>
			</div>

			<?php if (count($sous_rayons) > 1): ?>
			<nav class="sous-rayons" aria-label="Sous-rayons">
				<?php foreach ($sous_rayons as $s): ?>
				<a href="categorie.php?c=<?= e(rawurlencode($s['slug'])) ?>" class="sous-rayons__lien<?= $s['slug'] === $slug ? ' est-actif' : '' ?>"<?= $s['slug'] === $slug ? ' aria-current="page"' : '' ?>><?= e($s['nom']) ?> <span><?= (int) $s['nb'] ?></span></a>
				<?php endforeach; ?>
			</nav>
			<?php endif; ?>

			<div class="page-cat__corps">
				<aside class="filtres" id="filtres" aria-label="Filtres">
					<div class="filtres__tete">
						<h2 class="filtres__titre">Filtrer</h2>
						<button type="button" class="filtres__fermer" id="fermer-filtres" aria-label="Fermer les filtres"><?= icone('croix') ?></button>
					</div>
					<div id="filtres-contenu"></div>
					<button type="button" class="bouton bouton--plein filtres__voir" id="voir-resultats">Voir les résultats</button>
				</aside>

				<div class="page-cat__liste">
					<div class="barre-cat">
						<button type="button" class="bouton bouton--secondaire barre-cat__filtrer" id="ouvrir-filtres" aria-expanded="false" aria-controls="filtres">Filtrer</button>
						<div class="etiquettes" id="etiquettes"></div>
						<div class="barre-cat__choix">
							<label class="choix">Trier par
								<select id="tri">
									<option value="ventes">Meilleures ventes</option>
									<option value="prix_asc">Prix croissant</option>
									<option value="prix_desc">Prix décroissant</option>
									<option value="recent">Nouveautés</option>
									<option value="nom">Nom A → Z</option>
								</select>
							</label>
							<label class="choix">Afficher
								<select id="par-page">
									<option value="40">40</option>
									<option value="80">80</option>
									<option value="100">100</option>
								</select>
							</label>
						</div>
					</div>
					<div class="grille grille--cat" id="grille" aria-busy="true"></div>
					<nav class="pagination" id="pagination" aria-label="Pages"></nav>
				</div>
			</div>
		</section>

<?php page_fin(['assets/js/categorie.js']); ?>
