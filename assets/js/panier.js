// Volta — page panier (écran 6) : quantités, retrait, « Mettre de côté », code promo, récapitulatif.
// Tout est recalculé par le serveur : la page ne fait qu'afficher la réponse de api/panier.php.
(function () {
	'use strict';
	const { $, echapper, notifier, api, majCompteur, mettreDeCote } = window.Volta;
	const svg = (traces, taille = 16) => `<svg width="${taille}" height="${taille}" viewBox="0 0 24 24" aria-hidden="true">${traces}</svg>`;
	const COEUR = svg('<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>');
	const CROIX = svg('<path d="M6 6l12 12M18 6 6 18"/>');
	const CADEAU = svg('<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v9h14v-9M12 8S10.5 3 8 3a2.5 2.5 0 0 0 0 5M12 8s1.5-5 4-5a2.5 2.5 0 0 1 0 5"/>', 20);
	const fcfa = (n) => Number(n).toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ') + ' FCFA';
	const articles = (n) => n + (n > 1 ? ' articles' : ' article');

	// Bouton « Se connecter » des visiteurs : ouvre le panneau de l'en-tête.
	document.querySelector('[data-ouvrir-compte]')?.addEventListener('click', (e) => {
		e.stopPropagation();
		$('#ouvrir-compte').click();
	});

	const zone = $('#panier-zone');
	if (!zone) return;

	function ligne(l) {
		return `
			<li class="ligne-panier" data-id="${l.id}">
				<a href="produit.php?id=${l.id}" class="ligne-panier__visuel" tabindex="-1" aria-hidden="true"><img src="${echapper(l.image)}" alt=""></a>
				<div class="ligne-panier__infos">
					<h2 class="ligne-panier__titre"><a href="produit.php?id=${l.id}">${echapper(l.titre)}</a></h2>
					<p class="ligne-panier__stock${l.en_stock ? '' : ' ligne-panier__stock--epuise'}">${l.en_stock ? 'En stock · livrable en 48 h' : 'Épuisé : retirez-le pour commander'}</p>
					<p class="ligne-panier__actions">
						<button type="button" data-de-cote>${COEUR} Mettre de côté</button>
						<button type="button" data-retirer>${CROIX} Retirer</button>
					</p>
				</div>
				<div class="quantite__champ" role="group" aria-label="Quantité de ${echapper(l.titre)}">
					<button type="button" data-qte="-1" aria-label="Une pièce de moins"${l.quantite <= 1 ? ' disabled' : ''}>−</button>
					<output>${l.quantite}</output>
					<button type="button" data-qte="1" aria-label="Une pièce de plus"${l.quantite >= 10 ? ' disabled' : ''}>+</button>
				</div>
				<p class="ligne-panier__montant"><span class="ligne-panier__prix">${echapper(l.sous_total_texte)}</span>${l.ancien_total_texte ? `<s>${echapper(l.ancien_total_texte)}</s>` : ''}</p>
			</li>`;
	}

	function afficher(p) {
		$('#panier-nb').textContent = p.nombre ? `(${articles(p.nombre)})` : '';
		majCompteur(p.nombre);
		if (!p.lignes.length) {
			zone.innerHTML = `<div class="vide"><p class="vide__texte">Votre panier est vide pour le moment.</p>
				<div class="vide__actions"><a href="index.php" class="bouton">Continuer mes achats</a></div></div>`;
			return;
		}
		const part = Math.min(100, Math.round((p.total / p.seuil_livraison_offerte) * 100));
		const epuise = p.lignes.some((l) => !l.en_stock);
		zone.innerHTML = `
			<div class="bandeau-livraison${p.livraison_offerte ? ' est-offerte' : ''}">
				${CADEAU}
				<p>${p.livraison_offerte
					? 'Bonne nouvelle : <b>la livraison vous est offerte</b> (dès 50 000 FCFA d\'achat)'
					: `Plus que <b>${fcfa(p.reste_pour_livraison_offerte)}</b> pour profiter de la livraison offerte`}</p>
				<span class="bandeau-livraison__jauge" aria-hidden="true"><span style="width: ${part}%"></span></span>
			</div>
			<div class="panier">
				<div class="panier__colonne">
					<ul class="panier__lignes">${p.lignes.map(ligne).join('')}</ul>
					<form class="code-promo" id="form-code">
						${CADEAU}
						${p.code
							? `<p class="code-promo__actif">Code <b>${echapper(p.code)}</b> appliqué : −${echapper(p.remise_code_texte)}</p>
							   <button type="button" class="bouton bouton--secondaire" id="retirer-code">Retirer le code</button>`
							: `<label for="code" class="code-promo__label">Vous avez un code promo ?</label>
							   <input id="code" name="code" maxlength="30" autocomplete="off" placeholder="Saisissez votre code">
							   <button type="submit" class="bouton code-promo__appliquer">Appliquer</button>`}
						<p class="code-promo__erreur" id="erreur-code" role="alert"></p>
					</form>
				</div>
				<aside class="recap" aria-labelledby="titre-recap">
					<h2 class="recap__titre" id="titre-recap">Récapitulatif</h2>
					<dl class="recap__lignes">
						<div><dt>Sous-total (${articles(p.nombre)})</dt><dd>${echapper(p.sous_total_texte)}</dd></div>
						${p.economies ? `<div class="recap__vert"><dt>Économies</dt><dd>−${echapper(p.economies_texte)}</dd></div>` : ''}
						${p.remise_code ? `<div class="recap__vert"><dt>Code ${echapper(p.code)}</dt><dd>−${echapper(p.remise_code_texte)}</dd></div>` : ''}
						<div${p.livraison_offerte ? ' class="recap__vert"' : ''}><dt>Livraison</dt><dd>${p.livraison_offerte ? 'Offerte' : 'Selon votre quartier'}</dd></div>
						<div class="recap__total"><dt>Total</dt><dd>${echapper(p.total_texte)}</dd></div>
					</dl>
					${epuise
						? '<button type="button" class="bouton bouton--plein" disabled>Un article est épuisé</button>'
						: '<a href="commande.php" class="bouton bouton--plein recap__commander">Passer la commande</a>'}
					<p class="paiements"><span class="paiements__om">Orange Money</span><span class="paiements__mtn">MTN MoMo</span><span>Espèces</span></p>
				</aside>
			</div>`;
	}

	async function agir(promesse, li) {
		try {
			afficher(await promesse);
		} catch (err) {
			li?.classList.remove('est-retire');
			if (err.details && err.details.panier) afficher(err.details.panier);
			notifier(err.message);
		}
	}

	zone.addEventListener('click', (e) => {
		const bouton = e.target.closest('button');
		if (!bouton) return;
		if (bouton.id === 'retirer-code') { agir(api('api/panier.php?action=retirer_code', {})); return; }
		const li = bouton.closest('.ligne-panier');
		if (!li) return;
		const id = Number(li.dataset.id);
		if (bouton.hasAttribute('data-retirer') || bouton.hasAttribute('data-de-cote')) {
			if (bouton.hasAttribute('data-de-cote')) {
				mettreDeCote(id);
				notifier('Article mis de côté dans vos favoris');
			}
			li.classList.add('est-retire');
			agir(api('api/panier.php?action=retirer', { id }), li);
		} else if (bouton.dataset.qte) {
			const quantite = Number(li.querySelector('output').textContent) + Number(bouton.dataset.qte);
			if (quantite >= 1 && quantite <= 10) agir(api('api/panier.php?action=modifier', { id, quantite }), li);
		}
	});

	zone.addEventListener('submit', async (e) => {
		if (e.target.id !== 'form-code') return;
		e.preventDefault();
		const champ = $('#code');
		if (!champ.value.trim()) return;
		try {
			const p = await api('api/panier.php?action=code', { code: champ.value });
			afficher(p);
			notifier(p.message);
		} catch (err) {
			$('#erreur-code').textContent = err.message;
			champ.focus();
		}
	});

	afficher(JSON.parse($('#donnees-panier').textContent));
})();
