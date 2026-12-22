<?php
// Page « Mon panier » (écran 6 de la maquette).
// Le panier est calculé ici (prix relus en base, code promo revalidé) puis transmis en JSON
// à assets/js/panier.js, qui l'affiche et le met à jour via api/panier.php.
require 'includes/gabarit.php';

$client = client_connecte();
$panier = $client ? panier_contenu($conn, $client['id'], $_SESSION['code_promo'] ?? null) : null;

page_debut(['titre' => 'Mon panier', 'classe' => 'page-interieure']);
?>
		<section class="page-panier" aria-labelledby="titre-panier">
			<h1 class="titre-section" id="titre-panier">Mon panier <span class="page-panier__nb" id="panier-nb"></span></h1>

			<?php if (!$client): ?>
				<div class="vide">
					<p class="vide__texte">Connectez-vous pour retrouver votre panier.</p>
					<div class="vide__actions">
						<button type="button" class="bouton" data-ouvrir-compte>Se connecter</button>
						<a href="inscription.php" class="bouton bouton--secondaire">Créer un compte</a>
					</div>
				</div>
			<?php else: ?>
				<div id="panier-zone" aria-live="polite"></div>
				<script type="application/json" id="donnees-panier"><?= json_encode($panier, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
			<?php endif; ?>
		</section>
<?php page_fin(['assets/js/panier.js']); ?>
