<?php
// Page de commande (écran 7 de la maquette) : adresse, mode de livraison, paiement, récapitulatif.
// Le récapitulatif est recalculé par api/commande.php à chaque choix ; la commande part par POST.
require 'includes/gabarit.php';

$client = client_connecte();
if (!$client || panier_nombre($conn, $client['id']) === 0) {
	header('Location: panier.php');
	exit;
}

// Pré-remplissage depuis le compte : nom, téléphone, quartier et ville donnés à l'inscription.
$stmt = $conn->prepare('SELECT first_name, last_name, mobile, address1, address2 FROM user_info WHERE user_id = ?');
$stmt->bind_param('i', $client['id']);
$stmt->execute();
$compte = $stmt->get_result()->fetch_assoc() ?: [];
$zones = commande_zones($conn);
$relais = commande_relais($conn);
$zone_choisie = 0;
foreach ($zones as $ville => $quartiers) {
	foreach ($quartiers as $z) {
		if (strcasecmp($z['quartier'], trim($compte['address1'] ?? '')) === 0 && strcasecmp($ville, trim($compte['address2'] ?? '')) === 0) $zone_choisie = $z['id'];
	}
}
$donnees = ['zones' => $zones, 'relais' => $relais, 'zone_choisie' => $zone_choisie];

page_debut(['titre' => 'Commande', 'classe' => 'page-interieure']);
?>
		<section class="page-commande" aria-labelledby="titre-commande">
			<ol class="etapes" aria-label="Étapes de la commande">
				<li class="est-faite"><span class="etapes__rond"><?= icone('coche', 15) ?></span>Panier</li>
				<li class="est-courante" aria-current="step"><span class="etapes__rond">2</span>Livraison</li>
				<li><span class="etapes__rond">3</span>Paiement</li>
				<li><span class="etapes__rond">4</span>Confirmation</li>
			</ol>
			<h1 class="visuellement-cache" id="titre-commande">Finaliser ma commande</h1>

			<form class="commande-form" id="form-commande" novalidate>
				<div class="commande-form__colonne">
					<fieldset class="bloc-commande">
						<legend><span>1.</span> Adresse de livraison</legend>
						<div class="champs">
							<label class="champ">Nom et prénom *
								<input name="nom" id="nom" autocomplete="name" required maxlength="80" value="<?= e(trim(($compte['first_name'] ?? '') . ' ' . ($compte['last_name'] ?? ''))) ?>">
								<span class="champ__erreur" id="erreur-nom"></span>
							</label>
							<label class="champ">Téléphone (WhatsApp) *
								<input name="telephone" id="telephone" type="tel" autocomplete="tel" required inputmode="tel" placeholder="6 XX XX XX XX" value="<?= e($compte['mobile'] ?? '') ?>">
								<span class="champ__erreur" id="erreur-telephone"></span>
							</label>
							<label class="champ">Ville *
								<select id="ville" name="ville"></select>
							</label>
							<label class="champ">Quartier *
								<select id="quartier" name="zone_id"></select>
							</label>
							<label class="champ champ--large">Point de repère
								<input name="repere" id="repere" maxlength="160" placeholder="Ex. : derrière la pharmacie, portail bleu">
							</label>
						</div>
					</fieldset>

					<fieldset class="bloc-commande">
						<legend><span>2.</span> Mode de livraison</legend>
						<div class="options" id="options-livraison">
							<label class="option">
								<input type="radio" name="mode_livraison" value="domicile" checked>
								<span class="option__texte"><b id="titre-domicile">Livraison à domicile</b><span id="detail-domicile">Le livreur vous appelle avant de passer</span></span>
								<span class="option__prix" id="prix-domicile"></span>
							</label>
							<?php foreach ($relais as $r): ?>
							<label class="option" data-ville="<?= e($r['ville']) ?>">
								<input type="radio" name="mode_livraison" value="relais" data-relais="<?= (int) $r['id'] ?>">
								<span class="option__texte"><b>Retrait en point relais – <?= e($r['nom']) ?></b><span><?= e($r['adresse']) ?> · <?= e($r['horaires']) ?></span></span>
								<span class="option__prix option__prix--vert">Gratuit</span>
							</label>
							<?php endforeach; ?>
						</div>
						<p class="champ__erreur" id="erreur-livraison"></p>
					</fieldset>

					<fieldset class="bloc-commande">
						<legend><span>3.</span> Paiement</legend>
						<div class="options">
							<label class="option">
								<input type="radio" name="mode_paiement" value="livraison" checked>
								<span class="option__texte"><b>Paiement à la livraison</b><span>En espèces ou par Mobile Money au livreur</span>
									<span class="option__note" id="note-prepaiement"></span></span>
							</label>
							<label class="option">
								<input type="radio" name="mode_paiement" value="mobile_money">
								<span class="option__texte"><b>Orange Money / MTN MoMo</b><span>Nous vous envoyons la demande de paiement par téléphone après la commande</span></span>
							</label>
							<label class="option" id="option-3x">
								<input type="radio" name="mode_paiement" value="trois_fois">
								<span class="option__texte"><b>Paiement en 3 fois</b><span id="detail-3x">Dès 50 000 FCFA, sans frais</span></span>
							</label>
							<label class="option est-indisponible">
								<input type="radio" name="mode_paiement" value="carte" disabled>
								<span class="option__texte"><b>Carte bancaire</b><span>Bientôt disponible</span></span>
							</label>
						</div>
						<p class="champ__erreur" id="erreur-paiement"></p>
					</fieldset>
				</div>

				<aside class="recap" aria-labelledby="titre-recap">
					<h2 class="recap__titre" id="titre-recap">Récapitulatif</h2>
					<dl class="recap__lignes" id="recap-lignes" aria-live="polite"></dl>
					<p class="champ__erreur" id="erreur-generale" role="alert"></p>
					<button type="submit" class="bouton bouton--plein recap__commander" id="confirmer">Confirmer la commande <?= icone('fleche', 17) ?></button>
					<p class="paiements"><span class="paiements__om">Orange Money</span><span class="paiements__mtn">MTN MoMo</span><span>Espèces</span></p>
					<a href="panier.php" class="recap__retour">← Modifier mon panier</a>
				</aside>
			</form>
			<script type="application/json" id="donnees-commande"><?= json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
		</section>
<?php page_fin(['assets/js/commande.js']); ?>
