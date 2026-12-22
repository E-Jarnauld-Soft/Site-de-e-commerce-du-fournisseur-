<?php
// Page « Créer un compte ».  Envoi via assets/js/inscription.js → api/compte.php.
require 'includes/gabarit.php';

if (client_connecte()) {
    header('Location: index.php');
    exit;
}

page_debut(['titre' => 'Créer un compte', 'classe' => 'page-interieure']);
?>
		<section class="page page--etroite">
			<header class="page__tete">
				<p class="pastille"><span class="pastille__point" aria-hidden="true"></span>Bienvenue chez JU TECH</p>
				<h1 class="titre-section">Créer votre <span class="accent">compte</span></h1>
				<p class="page__intro">Suivez vos commandes, retrouvez votre panier sur tous vos appareils et profitez de la garantie 12 mois.</p>
			</header>

			<form class="formulaire" id="form-inscription" novalidate>
				<div class="formulaire__grille">
					<div class="champ">
						<label for="prenom">Prénom</label>
						<input id="prenom" name="prenom" autocomplete="given-name" required>
						<p class="champ__erreur" id="erreur-prenom"></p>
					</div>
					<div class="champ">
						<label for="nom">Nom</label>
						<input id="nom" name="nom" autocomplete="family-name" required>
						<p class="champ__erreur" id="erreur-nom"></p>
					</div>
					<div class="champ champ--large">
						<label for="email-inscription">E-mail</label>
						<input id="email-inscription" name="email" type="email" autocomplete="email" required>
						<p class="champ__erreur" id="erreur-email"></p>
					</div>
					<div class="champ">
						<label for="mot_de_passe">Mot de passe</label>
						<input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password" minlength="8" required aria-describedby="aide-mdp">
						<p class="champ__aide" id="aide-mdp">8 caractères minimum.</p>
						<p class="champ__erreur" id="erreur-mot_de_passe"></p>
					</div>
					<div class="champ">
						<label for="telephone">Téléphone</label>
						<input id="telephone" name="telephone" type="tel" inputmode="tel" autocomplete="tel" placeholder="6 91 23 45 67" required>
						<p class="champ__erreur" id="erreur-telephone"></p>
					</div>
					<div class="champ">
						<label for="adresse">Quartier / adresse</label>
						<input id="adresse" name="adresse" autocomplete="street-address" placeholder="Bonamoussadi, rue…" required>
						<p class="champ__erreur" id="erreur-adresse"></p>
					</div>
					<div class="champ">
						<label for="ville">Ville</label>
						<input id="ville" name="ville" autocomplete="address-level2" list="villes" required>
						<datalist id="villes">
							<option value="Douala"><option value="Yaoundé"><option value="Bafoussam"><option value="Garoua"><option value="Bamenda"><option value="Kribi"><option value="Limbé">
						</datalist>
						<p class="champ__erreur" id="erreur-ville"></p>
					</div>
				</div>
				<p class="formulaire__erreur" id="erreur-generale" role="alert"></p>
				<button type="submit" class="bouton">Créer mon compte
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
				</button>
			</form>
		</section>
<?php page_fin(['assets/js/inscription.js']); ?>
