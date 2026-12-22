// Volta — page de commande : ville → quartiers, mode de livraison, paiement, récapitulatif recalculé.
// Les montants viennent toujours de api/commande.php ; le navigateur n'envoie que des choix.
(function () {
	'use strict';
	const { $, $$, echapper, api, notifier } = window.Volta;
	const donnees = JSON.parse($('#donnees-commande').textContent);
	const form = $('#form-commande');
	const ville = $('#ville');
	const quartier = $('#quartier');
	const delai = (j) => (j <= 1 ? 'Livrée dès demain' : `Livrée sous ${j} jours`);
	let dernier = null;
	let numero = 0;

	/* ─── Ville et quartier ────────────────────────────────────── */
	const villes = Object.keys(donnees.zones);
	const villeDe = (id) => villes.find((v) => donnees.zones[v].some((z) => z.id === id));
	ville.innerHTML = villes.map((v) => `<option>${echapper(v)}</option>`).join('');
	ville.value = villeDe(donnees.zone_choisie) || villes[0];
	function remplirQuartiers(choisi) {
		quartier.innerHTML = '<option value="">Choisissez votre quartier</option>' + donnees.zones[ville.value]
			.map((z) => `<option value="${z.id}"${z.id === choisi ? ' selected' : ''}>${echapper(z.quartier)}</option>`).join('');
		// Les points relais de la ville choisie passent en premier.
		$$('#options-livraison [data-ville]').forEach((o) => { o.hidden = o.dataset.ville !== ville.value; });
		const relaisCache = $('#options-livraison [data-ville][hidden] input:checked');
		if (relaisCache) form.querySelector('input[value="domicile"]').checked = true;
	}
	remplirQuartiers(donnees.zone_choisie);

	function choix() {
		const livraison = form.querySelector('input[name="mode_livraison"]:checked');
		return {
			mode_livraison: livraison.value,
			zone_id: Number(quartier.value) || 0,
			relais_id: Number(livraison.dataset.relais) || 0,
			mode_paiement: form.querySelector('input[name="mode_paiement"]:checked')?.value || '',
		};
	}

	/* ─── Récapitulatif ────────────────────────────────────────── */
	async function recalculer() {
		const n = ++numero;
		const c = choix();
		const params = new URLSearchParams({ action: 'calculer', ...c });
		try {
			const r = await api('api/commande.php?' + params.toString());
			if (n !== numero) return;
			dernier = r;
			afficher(r, c);
		} catch (err) {
			if (n === numero) notifier(err.message);
		}
	}

	function afficher(r, c) {
		const z = r.zone;
		$('#titre-domicile').textContent = z ? `Livraison à domicile – ${z.quartier}` : 'Livraison à domicile';
		$('#detail-domicile').textContent = z ? `${delai(Number(z.delai_jours))} entre 9 h et 18 h · le livreur vous appelle avant de passer` : 'Choisissez votre quartier ci-dessus';
		const fraisZone = z ? Number(z.frais) : 0;
		$('#prix-domicile').innerHTML = !z ? '' : r.panier_offert || (c.mode_livraison === 'domicile' && r.frais_livraison === 0)
			? `<span class="option__prix--vert">Offerte</span> <s>${echapper(fraisZone.toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' '))} FCFA</s>`
			: `${echapper(fraisZone.toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' '))} FCFA`;
		$('#note-prepaiement').textContent = r.mode_paiement === 'livraison' && r.prepaiement
			? `Un acompte de ${r.prepaiement_texte} (20 %) est demandé par Mobile Money pour cette commande ; le reste se paie à la livraison.`
			: 'Aucune avance à payer. Au-delà de 150 000 FCFA, un acompte de 20 % par Mobile Money est demandé.';
		const option3x = $('#option-3x');
		const possible3x = r.echeance_3x !== null;
		option3x.classList.toggle('est-indisponible', !possible3x);
		option3x.querySelector('input').disabled = !possible3x;
		$('#detail-3x').textContent = possible3x ? `3 × ${r.echeance_3x_texte}, sans frais` : 'Dès 50 000 FCFA d\'achat';

		const lieu = c.mode_livraison === 'relais' && r.relais ? `Point relais ${r.relais.nom}` : (z ? `Livraison – ${z.quartier}` : 'Livraison');
		$('#recap-lignes').innerHTML = `
			<div><dt>Sous-total (${r.nombre} article${r.nombre > 1 ? 's' : ''})</dt><dd>${echapper(r.sous_total_texte)}</dd></div>
			${r.economies ? `<div class="recap__vert"><dt>Économies</dt><dd>−${echapper(r.economies_texte)}</dd></div>` : ''}
			${r.remise ? `<div class="recap__vert"><dt>Code ${echapper(r.code)}</dt><dd>−${echapper(r.remise_texte)}</dd></div>` : ''}
			<div${r.frais_livraison === 0 && (z || c.mode_livraison === 'relais') ? ' class="recap__vert"' : ''}><dt>${echapper(lieu)}</dt><dd>${c.mode_livraison === 'domicile' && !z ? 'Choisissez le quartier' : r.frais_livraison === 0 ? (c.mode_livraison === 'relais' ? 'Gratuit' : 'Offerte') : echapper(r.frais_livraison_texte)}</dd></div>
			<div class="recap__total"><dt>Total</dt><dd>${echapper(r.total_texte)}</dd></div>
			${r.mode_paiement === 'livraison' && r.prepaiement ? `<div><dt>Acompte Mobile Money</dt><dd>${echapper(r.prepaiement_texte)}</dd></div>` : ''}
			${r.mode_paiement === 'trois_fois' && r.echeance_3x ? `<div><dt>3 échéances de</dt><dd>${echapper(r.echeance_3x_texte)}</dd></div>` : ''}`;
		['livraison', 'paiement'].forEach((cle) => { $('#erreur-' + cle).textContent = ''; });
		if (r.erreurs && r.erreurs.paiement) $('#erreur-paiement').textContent = r.erreurs.paiement;
	}

	ville.addEventListener('change', () => { remplirQuartiers(0); recalculer(); });
	form.addEventListener('change', (e) => { if (e.target !== ville) recalculer(); });

	/* ─── Envoi ────────────────────────────────────────────────── */
	form.addEventListener('submit', async (e) => {
		e.preventDefault();
		$$('.champ__erreur').forEach((el) => { el.textContent = ''; });
		const bouton = $('#confirmer');
		bouton.disabled = true;
		try {
			const r = await api('api/commande.php?action=passer', { ...choix(), nom: $('#nom').value, telephone: $('#telephone').value, repere: $('#repere').value });
			window.location.href = r.url;
		} catch (err) {
			bouton.disabled = false;
			const erreurs = (err.details && err.details.erreurs) || {};
			let premier = null;
			Object.entries(erreurs).forEach(([cle, message]) => {
				const cible = $('#erreur-' + cle) || $('#erreur-generale');
				cible.textContent = message;
				premier = premier || ({ nom: '#nom', telephone: '#telephone', livraison: '#quartier' }[cle]);
			});
			if (!Object.keys(erreurs).length) $('#erreur-generale').textContent = err.message;
			if (premier) $(premier).focus();
		}
	});

	recalculer();
})();
