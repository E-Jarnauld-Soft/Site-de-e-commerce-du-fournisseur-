<?php
// Suivi d'une commande (écran 8) : jalons datés, articles, livraison et paiement.
// Seul le client qui a passé la commande la voit ; sinon 404, sans dire si elle existe.
require 'includes/gabarit.php';
require_once 'includes/config.php';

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

// Date de chaque statut atteint (la dernière fois qu'il l'a été).
$dates = [];
$notes = [];
foreach (commande_etapes($conn, $commande['id']) as $etape) {
	$dates[$etape['statut']] = $etape['cree_le'];
	$notes[$etape['statut']] = $etape['note'];
}
$jalons = array_values(array_filter(SUIVI_ORDRE, fn($s) => $s !== 'en_attente_paiement' || isset($dates['en_attente_paiement'])));
$statut = $commande['statut'];
$annulee = $statut === 'annulee';
$rang_actuel = array_search($statut, SUIVI_ORDRE, true);
$jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$quand = function ($date) use ($jours, $mois) {
	$t = strtotime($date);
	return $jours[(int) date('w', $t)] . ' ' . (int) date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' · ' . date('G \h i', $t);
};
$whatsapp = volta_lien_whatsapp(['titre' => 'commande ' . $commande['reference'], 'prix_texte' => $commande['total_texte']], 'Question sur ma commande.');

page_debut(['titre' => 'Commande ' . $commande['reference'], 'classe' => 'page-interieure']);
?>
		<section class="page-suivi">
			<nav class="fil" aria-label="Fil d'Ariane"><a href="index.php">Accueil</a> › <a href="commandes.php">Mes commandes</a> › <span aria-current="page">Commande <?= e($commande['reference']) ?></span></nav>

			<header class="suivi__tete">
				<div>
					<h1 class="suivi__titre">Commande <?= e($commande['reference']) ?></h1>
					<p class="suivi__meta">Passée le <?= e($quand($commande['cree_le'])) ?> · <?= (int) $commande['nombre'] ?> article<?= $commande['nombre'] > 1 ? 's' : '' ?> · <?= e($commande['total_texte']) ?></p>
				</div>
				<p class="commande__statut statut--<?= e($statut) ?>"><?= e($commande['statut_texte']) ?></p>
			</header>

			<div class="suivi__grille">
				<div class="suivi__bloc">
					<h2 class="suivi__sous-titre">Où en est ma commande ?</h2>
					<ol class="jalons">
						<?php foreach ($jalons as $s):
							$rang = array_search($s, SUIVI_ORDRE, true);
							$atteint = $annulee ? isset($dates[$s]) : $rang <= $rang_actuel;
							$courant = !$annulee && $s === $statut && $s !== 'livree';
							if ($annulee && !$atteint) continue; ?>
						<li class="jalon<?= $atteint ? ' est-atteint' : '' ?><?= $courant ? ' est-courant' : '' ?>">
							<span class="jalon__rond" aria-hidden="true"><?= $courant ? icone('camion', 16) : ($atteint ? icone('coche', 15) : '') ?></span>
							<span class="jalon__texte"><b><?= e(COMMANDE_STATUTS[$s]) ?></b>
								<span><?= !$atteint ? 'À venir' : (isset($dates[$s]) ? e($quand($dates[$s])) . ($notes[$s] !== '' ? ' · ' . e($notes[$s]) : '') : 'Étape franchie') ?></span></span>
						</li>
						<?php endforeach; ?>
						<?php if ($annulee): ?>
						<li class="jalon est-annule">
							<span class="jalon__rond" aria-hidden="true">×</span>
							<span class="jalon__texte"><b>Commande annulée</b><span><?= e($quand($dates['annulee'] ?? $commande['cree_le'])) ?><?= ($notes['annulee'] ?? '') !== '' ? ' · ' . e($notes['annulee']) : '' ?></span></span>
						</li>
						<?php endif; ?>
					</ol>
				</div>

				<div class="suivi__bloc">
					<h2 class="suivi__sous-titre">Articles</h2>
					<ul class="commande__lignes">
						<?php foreach ($commande['lignes'] as $l): ?>
						<li>
							<?php if ($l['image']): ?><img src="<?= e($l['image']) ?>" alt=""><?php else: ?><span></span><?php endif; ?>
							<span class="commande__titre"><a href="produit.php?id=<?= (int) $l['id'] ?>"><?= e($l['titre']) ?></a>
								<?php if ($statut === 'livree' && avis_peut_noter($conn, $client['id'], $l['id'])): ?>
								<a class="suivi__avis" href="produit.php?id=<?= (int) $l['id'] ?>#avis"><?= icone('etoile', 14) ?> Donner mon avis</a>
								<?php endif; ?></span>
							<span class="commande__qte">× <?= (int) $l['quantite'] ?></span>
							<span class="commande__montant"><?= e($l['montant_texte']) ?></span>
						</li>
						<?php endforeach; ?>
					</ul>
					<h2 class="suivi__sous-titre">Livraison et paiement</h2>
					<p class="suivi__texte"><?= $commande['mode_livraison'] === 'relais' ? 'Point relais ' . e($commande['relais']) . ' – ' . e($commande['relais_adresse']) : e($commande['zone']) . ($commande['repere'] !== '' ? ' · ' . e($commande['repere']) : '') ?></p>
					<p class="suivi__texte"><?= e($commande['paiement_texte']) ?> · <?= e($commande['total_texte']) ?><?= $commande['prepaiement'] ? ' (acompte ' . e($commande['prepaiement_texte']) . ')' : '' ?></p>
					<?php if ($whatsapp): ?>
					<a class="bouton suivi__aide" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icone('bulle', 17) ?> Besoin d'aide ? Écrivez-nous sur WhatsApp</a>
					<?php endif; ?>
				</div>
			</div>
		</section>
<?php page_fin(); ?>
