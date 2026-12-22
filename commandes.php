<?php
// Page « Mes commandes » : historique réel du client connecté.
require 'includes/gabarit.php';

$client = client_connecte();
if (!$client) {
    header('Location: index.php');
    exit;
}
$commandes = commandes_du_client($conn, $client['id']);

page_debut(['titre' => 'Mes commandes', 'classe' => 'page-interieure']);
?>
		<section class="page">
			<header class="page__tete">
				<p class="pastille"><span class="pastille__point" aria-hidden="true"></span>Espace client</p>
				<h1 class="titre-section">Mes <span class="accent">commandes</span></h1>
			</header>

			<?php if (!$commandes): ?>
				<div class="vide">
					<p class="vide__texte">Vous n'avez pas encore passé de commande.</p>
					<div class="vide__actions"><a href="index.php" class="bouton">Découvrir la boutique</a></div>
				</div>
			<?php else: ?>
				<ol class="commandes">
					<?php foreach ($commandes as $i => $c): ?>
					<li class="commande reveal" style="--i: <?= min($i, 6) ?>">
						<header class="commande__tete">
							<div>
								<p class="commande__ref">Commande <?= e($c['reference']) ?></p>
								<p class="commande__date">Passée le <?= e(date('d/m/Y', strtotime($c['cree_le']))) ?> · <?= e($c['paiement_texte']) ?></p>
								<p class="commande__statut statut--<?= e($c['statut']) ?>"><?= e($c['statut_texte']) ?></p>
							</div>
							<div class="commande__droite">
								<p class="commande__total"><?= e($c['total_texte']) ?></p>
								<a href="suivi.php?ref=<?= e(rawurlencode($c['reference'])) ?>" class="bouton commande__suivre">Suivre</a>
							</div>
						</header>
						<ul class="commande__lignes">
							<?php foreach ($c['lignes'] as $l): ?>
							<li>
								<?php if ($l['image']): ?><img src="<?= e($l['image']) ?>" alt=""><?php endif; ?>
								<span class="commande__titre"><?= e($l['titre']) ?></span>
								<span class="commande__qte">× <?= (int) $l['quantite'] ?></span>
								<span class="commande__montant"><?= e($l['montant_texte']) ?></span>
							</li>
							<?php endforeach; ?>
						</ul>
					</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</section>
<?php page_fin(); ?>
