<?php
// Administration des commandes : liste filtrée par statut et changement de statut.
// Réservée aux comptes marqués est_admin = 1 (à la main, voir migrations/008_suivi.sql) ; 404 pour tous les autres.
// Le changement de statut est un formulaire POST classique protégé par le jeton CSRF, suivi d'une redirection (303).
require 'includes/gabarit.php';

$client = client_connecte();
if (!$client || !est_admin($conn, $client['id'])) {
	http_response_code(404);
	page_debut(['titre' => 'Page introuvable', 'classe' => 'page-interieure']);
	echo '<section class="page"><div class="vide"><p class="vide__texte">Cette page est introuvable.</p></div></section>';
	page_fin();
	exit;
}

$filtre = isset(COMMANDE_STATUTS[$_GET['statut'] ?? '']) ? $_GET['statut'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!csrf_valide($_POST['csrf'] ?? '')) {
		http_response_code(403);
		exit('Session expirée : rechargez la page.');
	}
	$reference = (string) ($_POST['reference'] ?? '');
	$statut = (string) ($_POST['statut'] ?? '');
	$stmt = $conn->prepare('SELECT id FROM commandes WHERE reference = ?');
	$stmt->bind_param('s', $reference);
	$stmt->execute();
	$id = (int) ($stmt->get_result()->fetch_row()[0] ?? 0);
	$ok = $id && commande_changer_statut($conn, $id, $statut, (string) ($_POST['note'] ?? ''));
	$_SESSION['admin_message'] = $ok
		? "Commande $reference : " . mb_strtolower(COMMANDE_STATUTS[$statut]) . '.'
		: "Commande $reference : changement refusé (statut déjà atteint ou impossible).";
	$retour = isset(COMMANDE_STATUTS[$_POST['filtre'] ?? '']) ? '?statut=' . rawurlencode($_POST['filtre']) : '';
	header('Location: admin-commandes.php' . $retour, true, 303);
	exit;
}

$message = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);
$commandes = commandes_admin($conn, $filtre);
$comptes = [];
foreach ($conn->query('SELECT statut, COUNT(*) FROM commandes GROUP BY statut')->fetch_all() as [$s, $n]) $comptes[$s] = (int) $n;

page_debut(['titre' => 'Administration des commandes', 'classe' => 'page-interieure']);
?>
		<section class="page-admin">
			<header class="page__tete">
				<p class="pastille"><span class="pastille__point" aria-hidden="true"></span>Administration</p>
				<h1 class="titre-section">Commandes</h1>
			</header>
			<?php if ($message): ?><p class="admin__message" role="status"><?= e($message) ?></p><?php endif; ?>

			<nav class="admin__filtres" aria-label="Filtrer par statut">
				<a href="admin-commandes.php"<?= $filtre === '' ? ' aria-current="page"' : '' ?>>Toutes (<?= array_sum($comptes) ?>)</a>
				<?php foreach (COMMANDE_STATUTS as $s => $nom): ?>
				<a href="admin-commandes.php?statut=<?= e($s) ?>"<?= $filtre === $s ? ' aria-current="page"' : '' ?>><?= e($nom) ?> (<?= $comptes[$s] ?? 0 ?>)</a>
				<?php endforeach; ?>
			</nav>

			<?php if (!$commandes): ?>
			<p class="vide__texte">Aucune commande<?= $filtre ? ' avec ce statut' : '' ?>.</p>
			<?php else: ?>
			<ul class="admin__liste">
				<?php foreach ($commandes as $c): $suivants = commande_statuts_suivants($c['statut']); ?>
				<li class="admin__commande">
					<div class="admin__infos">
						<p class="commande__ref"><?= e($c['reference']) ?> <span class="commande__statut statut--<?= e($c['statut']) ?>"><?= e($c['statut_texte']) ?></span></p>
						<p class="commande__date"><?= e(date('d/m/Y H:i', strtotime($c['cree_le']))) ?> · <?= e($c['nom']) ?> · <a href="tel:+237<?= e($c['telephone']) ?>"><?= e($c['telephone']) ?></a></p>
						<p class="commande__date"><?= $c['mode_livraison'] === 'relais' ? 'Point relais ' . e($c['relais']) : e($c['zone'] ?? '—') ?><?= $c['repere'] !== '' ? ' · ' . e($c['repere']) : '' ?></p>
						<p class="commande__date"><?= (int) $c['nombre'] ?> article<?= $c['nombre'] > 1 ? 's' : '' ?> : <?= e(implode(', ', array_map(fn($l) => $l['titre'] . ' × ' . $l['quantite'], $c['lignes']))) ?></p>
					</div>
					<div class="admin__droite">
						<p class="commande__total"><?= e($c['total_texte']) ?></p>
						<p class="commande__date"><?= e($c['paiement_texte']) ?><?= $c['prepaiement'] ? ' · acompte ' . e($c['prepaiement_texte']) : '' ?></p>
						<?php if ($suivants): ?>
						<form method="post" class="admin__form">
							<input type="hidden" name="csrf" value="<?= e(csrf_jeton()) ?>">
							<input type="hidden" name="reference" value="<?= e($c['reference']) ?>">
							<input type="hidden" name="filtre" value="<?= e($filtre) ?>">
							<label class="visuellement-cache" for="statut-<?= (int) $c['id'] ?>">Nouveau statut</label>
							<select name="statut" id="statut-<?= (int) $c['id'] ?>">
								<?php foreach ($suivants as $s): ?><option value="<?= e($s) ?>"><?= e(COMMANDE_STATUTS[$s]) ?></option><?php endforeach; ?>
							</select>
							<label class="visuellement-cache" for="note-<?= (int) $c['id'] ?>">Note</label>
							<input name="note" id="note-<?= (int) $c['id'] ?>" maxlength="160" placeholder="Note (ex. livreur Paul)">
							<button type="submit" class="bouton bouton--plein">Valider</button>
						</form>
						<?php endif; ?>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
		</section>
<?php page_fin(); ?>
