<?php
	// Fiche produit (écran 5 de la maquette) : produit.php?id=<n>
	// Tout le contenu est rendu ici ; assets/js/produit.js gère vignettes, quantité, onglets et produits liés.
	require 'includes/gabarit.php';
	require_once 'includes/config.php';

	$fiche = ctype_digit((string) ($_GET['id'] ?? '')) ? catalogue_fiche($conn, (int) $_GET['id']) : null;

	if ($fiche === null) {
		http_response_code(404);
		page_debut(['titre' => 'Produit introuvable', 'classe' => 'page-interieure']);
		?>
		<section class="page-cat page-cat--vide">
			<h1 class="titre-section">Produit introuvable</h1>
			<p>Ce produit n'existe pas ou n'est plus en vente.</p>
			<a href="index.php" class="bouton">Retour à l'accueil</a>
		</section>
		<?php
		page_fin();
		exit;
	}

	$client = client_connecte();
	$peut_noter = $client && avis_peut_noter($conn, $client['id'], $fiche['id']);

	// Fil d'Ariane : rayon › sous-rayon du produit.
	$rayon = $sous_rayon = null;
	foreach (catalogue_rayons($conn) as $r) {
		foreach ($r['enfants'] as $s) {
			if ($s['id'] === $fiche['categorie_id']) { $rayon = $r; $sous_rayon = $s; }
		}
	}

	$adresse = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/produit.php?id=' . $fiche['id'];
	$whatsapp = volta_lien_whatsapp($fiche, $adresse);
	$lies = catalogue_lies($conn, $fiche['id']);
	$caracteristiques = array_merge(
		[['nom' => 'Marque', 'valeur' => $fiche['marque'] ?? '—'],
		 ['nom' => 'État', 'valeur' => ['neuf' => 'Neuf', 'reconditionne' => 'Reconditionné', 'occasion' => 'Occasion'][$fiche['etat']] ?? $fiche['etat']]],
		$fiche['attributs']
	);
	$note = $fiche['note_moyenne'] !== null ? str_replace('.', ',', (string) $fiche['note_moyenne']) : null;

	page_debut([
		'titre' => $fiche['titre'],
		'description' => mb_substr($fiche['titre'] . ' à ' . $fiche['prix_texte'] . '. ' . $fiche['description'], 0, 155),
		'classe' => 'page-interieure',
	]);
?>
		<div class="fiche-page">
			<nav class="fil" aria-label="Fil d'Ariane">
				<a href="index.php">Accueil</a>
				<?php if ($rayon): ?>
				<span aria-hidden="true">›</span><a href="categorie.php?c=<?= e(rawurlencode($rayon['slug'])) ?>"><?= e($rayon['nom']) ?></a>
				<span aria-hidden="true">›</span><a href="categorie.php?c=<?= e(rawurlencode($sous_rayon['slug'])) ?>"><?= e($sous_rayon['nom']) ?></a>
				<?php endif; ?>
				<span aria-hidden="true">›</span><span aria-current="page"><?= e($fiche['titre']) ?></span>
			</nav>

			<section class="fiche" aria-labelledby="titre-produit">
				<div class="fiche__galerie">
					<?php if (count($fiche['images']) > 1): ?>
					<div class="fiche__vignettes" role="group" aria-label="Photos du produit">
						<?php foreach ($fiche['images'] as $i => $image): ?>
						<button type="button" class="fiche__vignette<?= $i === 0 ? ' est-active' : '' ?>" data-image="<?= e($image) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Photo <?= $i + 1 ?>">
							<img src="<?= e($image) ?>" alt="">
						</button>
						<?php endforeach; ?>
					</div>
					<?php endif; ?>
					<div class="fiche__image">
						<?php if ($fiche['remise_pct']): ?><span class="carte__remise fiche__remise">-<?= (int) $fiche['remise_pct'] ?> %</span><?php endif; ?>
						<img id="image-principale" src="<?= e($fiche['images'][0]) ?>" alt="<?= e($fiche['titre']) ?>">
					</div>
				</div>

				<div class="fiche__infos">
					<?php if ($fiche['en_stock']): ?>
					<span class="fiche__stock"><?= icone('coche', 14) ?> En stock · livraison dès demain à Douala</span>
					<?php else: ?>
					<span class="fiche__stock fiche__stock--epuise">Épuisé pour le moment</span>
					<?php endif; ?>
					<h1 class="fiche__titre" id="titre-produit"><?= e($fiche['titre']) ?></h1>
					<div class="fiche__meta">
						<?php if ($note !== null): ?>
						<a href="#onglet-avis" class="fiche__note" data-ouvrir-onglet="avis"><?= icone('etoile', 16) ?><b><?= e($note) ?></b> (<?= (int) $fiche['nb_avis'] ?> avis)</a>
						<?php endif; ?>
						<span>Marque : <b><?= e($fiche['marque'] ?? '—') ?></b></span>
					</div>
					<p class="fiche__prix">
						<span class="fiche__prix-actuel"><?= e($fiche['prix_texte']) ?></span>
						<?php if ($fiche['ancien_prix_texte']): ?><s class="fiche__prix-ancien"><?= e($fiche['ancien_prix_texte']) ?></s><?php endif; ?>
					</p>
					<?php if ($fiche['echeance_3x']): ?>
					<p class="fiche__3x">ou <b>3 × <?= e(prix_fcfa($fiche['echeance_3x'])) ?></b> sans frais avec le paiement échelonné</p>
					<?php endif; ?>
					<dl class="fiche__caract">
						<?php foreach (array_slice($caracteristiques, 0, 6) as $c): ?>
						<div><dt><?= e($c['nom']) ?></dt><dd><?= e($c['valeur']) ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</div>

				<aside class="fiche__achat" aria-label="Acheter">
					<div class="quantite">
						<label for="quantite">Quantité</label>
						<div class="quantite__champ">
							<button type="button" id="moins" aria-label="Une pièce de moins"><?= icone('moins', 18) ?></button>
							<input type="number" id="quantite" value="1" min="1" max="<?= PANIER_QTE_MAX ?>" inputmode="numeric">
							<button type="button" id="plus" aria-label="Une pièce de plus"><?= icone('plus', 18) ?></button>
						</div>
					</div>
					<button type="button" class="bouton bouton--plein fiche__panier" id="ajouter-fiche" data-id="<?= (int) $fiche['id'] ?>" data-titre="<?= e($fiche['titre']) ?>"<?= $fiche['en_stock'] ? '' : ' disabled' ?>>
						<?= icone('panier', 18) ?><?= $fiche['en_stock'] ? 'Ajouter au panier' : 'Épuisé' ?>
					</button>
					<?php if ($whatsapp): ?>
					<a href="<?= e($whatsapp) ?>" class="bouton bouton--plein fiche__whatsapp" target="_blank" rel="noopener"><?= icone('bulle', 18) ?>Commander sur WhatsApp</a>
					<?php endif; ?>
					<ul class="fiche__garanties">
						<li><?= icone('camion', 20) ?><span><b>Livraison</b>Offerte dès 50 000 FCFA d'achat. Douala : dès demain ; autres villes : 2 à 4 jours. Point relais gratuit.</span></li>
						<li><?= icone('bouclier', 20) ?><span><b>Paiement à la livraison</b>Espèces, Orange Money ou MTN MoMo</span></li>
						<li><?= icone('retour', 20) ?><span><b>Retour sous 10 jours</b>Échange ou remboursement</span></li>
					</ul>
				</aside>
			</section>

			<section class="onglets" aria-label="Détails du produit">
				<div class="onglets__liste" role="tablist">
					<button type="button" role="tab" id="tab-description" aria-controls="onglet-description" aria-selected="true">Description</button>
					<button type="button" role="tab" id="tab-caract" aria-controls="onglet-caract" aria-selected="false" tabindex="-1">Caractéristiques</button>
					<button type="button" role="tab" id="tab-avis" aria-controls="onglet-avis" aria-selected="false" tabindex="-1">Avis clients (<?= (int) $fiche['nb_avis'] ?>)</button>
					<button type="button" role="tab" id="tab-livraison" aria-controls="onglet-livraison" aria-selected="false" tabindex="-1">Livraison et retours</button>
				</div>
				<div class="onglets__panneau" role="tabpanel" id="onglet-description" aria-labelledby="tab-description" tabindex="0">
					<p><?= nl2br(e($fiche['description'] !== '' ? $fiche['description'] : 'Description à venir.')) ?></p>
				</div>
				<div class="onglets__panneau" role="tabpanel" id="onglet-caract" aria-labelledby="tab-caract" tabindex="0" hidden>
					<dl class="fiche__caract fiche__caract--complet">
						<?php foreach ($caracteristiques as $c): ?>
						<div><dt><?= e($c['nom']) ?></dt><dd><?= e($c['valeur']) ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</div>
				<div class="onglets__panneau" role="tabpanel" id="onglet-avis" aria-labelledby="tab-avis" tabindex="0" hidden>
					<?php if ($peut_noter): ?>
					<form class="form-avis" id="form-avis" data-produit="<?= (int) $fiche['id'] ?>" novalidate>
						<fieldset class="form-avis__note">
							<legend>Votre note sur ce produit *</legend>
							<div class="form-avis__etoiles">
							<?php for ($n = 5; $n >= 1; $n--): ?>
							<input type="radio" name="note" id="note-<?= $n ?>" value="<?= $n ?>"><label for="note-<?= $n ?>" title="<?= $n ?> sur 5"><span class="visuellement-cache"><?= $n ?> sur 5</span>★</label>
							<?php endfor; ?>
							</div>
						</fieldset>
						<label class="champ champ--large">Votre avis (facultatif)
							<textarea name="texte" maxlength="1000" rows="4" placeholder="Qualité, livraison, ce qui vous a plu…"></textarea>
						</label>
						<p class="champ__erreur" id="erreur-avis" role="alert"></p>
						<button type="submit" class="bouton bouton--plein">Publier mon avis</button>
					</form>
					<?php endif; ?>
					<?php if (!$fiche['avis']): ?>
					<p>Aucun avis pour le moment. Les clients pourront noter ce produit après sa livraison.</p>
					<?php else: ?>
					<ul class="avis">
						<?php foreach ($fiche['avis'] as $a): ?>
						<li class="avis__item">
							<span class="avis__note" aria-label="<?= (int) $a['note'] ?> sur 5"><?= str_repeat('★', $a['note']) . str_repeat('☆', 5 - $a['note']) ?></span>
							<p><?= nl2br(e($a['texte'])) ?></p>
							<span class="avis__auteur"><?= e($a['auteur']) ?> · <?= e(date('d/m/Y', strtotime($a['date']))) ?></span>
						</li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
				</div>
				<div class="onglets__panneau" role="tabpanel" id="onglet-livraison" aria-labelledby="tab-livraison" tabindex="0" hidden>
					<ul class="liste-simple">
						<li>Livraison offerte dès 50 000 FCFA d'achat ; en dessous, les frais dépendent de votre quartier (par exemple 1 000 FCFA à Bonamoussadi).</li>
						<li>Douala : livraison dès le lendemain. Autres villes : 2 à 4 jours. Retrait gratuit en point relais.</li>
						<li>Paiement à la livraison en espèces, Orange Money ou MTN MoMo. Au-delà de 150 000 FCFA, un acompte de 20 % est demandé par Mobile Money.</li>
						<li>Retour sous 10 jours : échange ou remboursement.</li>
					</ul>
				</div>
			</section>

			<?php if ($lies): ?>
			<section class="catalogue" aria-labelledby="titre-lies">
				<div class="section-tete">
					<h2 class="titre-section" id="titre-lies">Souvent achetés ensemble</h2>
					<?php if ($sous_rayon): ?><a href="categorie.php?c=<?= e(rawurlencode($sous_rayon['slug'])) ?>" class="lien-tout">Voir tout <?= icone('fleche', 16) ?></a><?php endif; ?>
				</div>
				<div class="grille grille--lies" id="lies"></div>
				<script type="application/json" id="donnees-lies"><?= json_encode($lies, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
			</section>
			<?php endif; ?>
		</div>

<?php page_fin(['assets/js/produit.js']); ?>
