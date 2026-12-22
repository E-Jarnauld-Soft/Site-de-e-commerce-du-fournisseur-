<?php
// Page « Mon panier ».  Le contenu est affiché par PHP ; assets/js/panier.js
// gère quantités, suppression et commande via api/panier.php.
require 'includes/gabarit.php';

$client = client_connecte();
$panier = $client ? panier_contenu($conn, $client['id']) : null;

page_debut(['titre' => 'Mon panier', 'classe' => 'page-interieure']);
?>
		<section class="page">
			<header class="page__tete">
				<p class="pastille"><span class="pastille__point" aria-hidden="true"></span>Votre sélection</p>
				<h1 class="titre-section">Mon <span class="accent">panier</span></h1>
			</header>

			<?php if (!$client): ?>
				<div class="vide">
					<p class="vide__texte">Connectez-vous pour retrouver votre panier.</p>
					<div class="vide__actions">
						<button type="button" class="bouton" data-ouvrir-compte>Se connecter</button>
						<a href="inscription.php" class="bouton bouton--secondaire">Créer un compte</a>
					</div>
				</div>
			<?php else: ?>
			<div class="panier" id="panier" <?= $panier['lignes'] ? '' : 'hidden' ?>>
				<ul class="panier__lignes" id="panier-lignes">
					<?php foreach ($panier['lignes'] as $l): ?>
					<li class="ligne-panier" data-id="<?= $l['id'] ?>">
						<a href="index.php#catalogue" class="ligne-panier__visuel"><img src="<?= e($l['image']) ?>" alt=""></a>
						<div class="ligne-panier__infos">
							<h2 class="ligne-panier__titre"><?= e($l['titre']) ?></h2>
							<p class="ligne-panier__prix"><?= e($l['prix_texte']) ?> l'unité</p>
						</div>
						<div class="quantite" role="group" aria-label="Quantité de <?= e($l['titre']) ?>">
							<button type="button" data-qte="-1" aria-label="Retirer un">−</button>
							<output><?= $l['quantite'] ?></output>
							<button type="button" data-qte="1" aria-label="Ajouter un">+</button>
						</div>
						<p class="ligne-panier__sous-total"><?= e($l['sous_total_texte']) ?></p>
						<button type="button" class="ligne-panier__retirer" data-retirer aria-label="Retirer <?= e($l['titre']) ?> du panier">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
						</button>
					</li>
					<?php endforeach; ?>
				</ul>

				<aside class="recap" aria-labelledby="titre-recap">
					<h2 class="recap__titre" id="titre-recap">Récapitulatif</h2>
					<dl class="recap__lignes">
						<div><dt>Articles</dt><dd id="recap-nombre"><?= $panier['nombre'] ?></dd></div>
						<div><dt>Livraison</dt><dd>Offerte à Douala et Yaoundé</dd></div>
						<div class="recap__total"><dt>Total</dt><dd id="recap-total"><?= e($panier['total_texte']) ?></dd></div>
					</dl>
					<button type="button" class="bouton bouton--plein" id="commander">Valider la commande
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
					</button>
					<p class="recap__note">Paiement à la livraison, en espèces ou par Orange Money / MTN MoMo. Garantie 12 mois sur chaque appareil.</p>
				</aside>
			</div>

			<div class="vide" id="panier-vide" <?= $panier['lignes'] ? 'hidden' : '' ?>>
				<p class="vide__texte">Votre panier est vide pour le moment.</p>
				<div class="vide__actions"><a href="index.php#catalogue" class="bouton">Voir les appareils</a></div>
			</div>

			<div class="confirmation" id="confirmation" hidden tabindex="-1">
				<p class="pastille"><span class="pastille__point" aria-hidden="true"></span>Commande confirmée</p>
				<h2 class="titre-section">Merci, <span class="accent"><?= e($client['prenom']) ?>.</span></h2>
				<p class="confirmation__texte">Votre commande <strong id="confirmation-ref"></strong> d'un montant de <strong id="confirmation-total"></strong> est enregistrée. Nous vous appelons sous 24 h pour convenir de la livraison.</p>
				<div class="vide__actions">
					<a href="commandes.php" class="bouton">Suivre mes commandes</a>
					<a href="index.php#catalogue" class="bouton bouton--secondaire">Continuer mes achats</a>
				</div>
			</div>
			<?php endif; ?>
		</section>
<?php page_fin(['assets/js/panier.js']); ?>
