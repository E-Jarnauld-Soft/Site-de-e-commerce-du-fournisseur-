<?php
// Confirmation de commande : visible seulement par le client qui l'a passée (sinon 404).
require 'includes/gabarit.php';

$client = client_connecte();
$commande = $client ? commande_par_reference($conn, $client['id'], (string) ($_GET['ref'] ?? '')) : null;
if (!$commande) {
	http_response_code(404);
	page_debut(['titre' => 'Commande introuvable', 'classe' => 'page-interieure']);
	echo '<section class="page"><div class="vide"><p class="vide__texte">Cette commande est introuvable.</p>'
		. '<div class="vide__actions"><a href="commandes.php" class="bouton">Mes commandes</a></div></div></section>';
	page_fin();
	exit;
}
$attente = $commande['statut'] === 'en_attente_paiement';

page_debut(['titre' => 'Commande ' . $commande['reference'], 'classe' => 'page-interieure']);
?>
		<section class="page-commande">
			<ol class="etapes" aria-label="Étapes de la commande">
				<li class="est-faite"><span class="etapes__rond"><?= icone('coche', 15) ?></span>Panier</li>
				<li class="est-faite"><span class="etapes__rond"><?= icone('coche', 15) ?></span>Livraison</li>
				<li class="est-faite"><span class="etapes__rond"><?= icone('coche', 15) ?></span>Paiement</li>
				<li class="est-courante" aria-current="step"><span class="etapes__rond">4</span>Confirmation</li>
			</ol>

			<div class="confirmation">
				<span class="confirmation__icone" aria-hidden="true"><?= icone('coche', 34) ?></span>
				<h1 class="confirmation__titre">Merci, votre commande est enregistrée !</h1>
				<p class="confirmation__ref">Commande <strong><?= e($commande['reference']) ?></strong> · <?= (int) $commande['nombre'] ?> article<?= $commande['nombre'] > 1 ? 's' : '' ?> · <?= e($commande['total_texte']) ?></p>

				<?php if ($attente): ?>
				<p class="confirmation__note">
					<?php if ($commande['mode_paiement'] === 'livraison'): ?>
						Nous vous appelons au <?= e($commande['telephone']) ?> pour l'acompte de <strong><?= e($commande['prepaiement_texte']) ?></strong> par Mobile Money. Le reste se paie à la livraison.
					<?php elseif ($commande['mode_paiement'] === 'trois_fois'): ?>
						Nous vous appelons au <?= e($commande['telephone']) ?> pour la première des 3 échéances de <strong><?= e(prix_fcfa(catalogue_echeance_3x($commande['total']))) ?></strong>.
					<?php else: ?>
						Vous allez recevoir la demande de paiement Mobile Money de <strong><?= e($commande['total_texte']) ?></strong> au <?= e($commande['telephone']) ?>.
					<?php endif; ?>
					Votre commande sera préparée dès réception du paiement.
				</p>
				<?php else: ?>
				<p class="confirmation__note">Le livreur vous appelle au <?= e($commande['telephone']) ?> avant de passer. Paiement à la livraison : <strong><?= e($commande['total_texte']) ?></strong>.</p>
				<?php endif; ?>

				<dl class="confirmation__infos">
					<div><dt>Livraison</dt><dd><?= $commande['mode_livraison'] === 'relais' ? 'Point relais ' . e($commande['relais']) . ' – ' . e($commande['relais_adresse']) : e($commande['zone']) . ($commande['repere'] !== '' ? ' · ' . e($commande['repere']) : '') ?></dd></div>
					<div><dt>Paiement</dt><dd><?= e($commande['paiement_texte']) ?></dd></div>
				</dl>

				<ul class="commande__lignes">
					<?php foreach ($commande['lignes'] as $l): ?>
					<li>
						<?php if ($l['image']): ?><img src="<?= e($l['image']) ?>" alt=""><?php else: ?><span></span><?php endif; ?>
						<span class="commande__titre"><?= e($l['titre']) ?></span>
						<span class="commande__qte">× <?= (int) $l['quantite'] ?></span>
						<span class="commande__montant"><?= e($l['montant_texte']) ?></span>
					</li>
					<?php endforeach; ?>
				</ul>

				<div class="confirmation__actions">
					<a href="suivi.php?ref=<?= e(rawurlencode($commande['reference'])) ?>" class="bouton bouton--plein">Suivre ma commande</a>
					<a href="index.php" class="bouton">Continuer mes achats</a>
				</div>
			</div>
		</section>
<?php page_fin(); ?>
