// Volta — page panier : quantités, suppression, commande.
(function () {
	'use strict';
	const { $, notifier, api, majCompteur } = window.Volta;

	// Bouton « Se connecter » des visiteurs : ouvre le panneau de l'en-tête.
	document.querySelector('[data-ouvrir-compte]')?.addEventListener('click', (e) => {
		e.stopPropagation();
		$('#ouvrir-compte').click();
	});

	const liste = $('#panier-lignes');
	if (!liste) return;

	function afficher(panier) {
		// Met à jour chaque ligne restante et supprime celles qui ont disparu.
		const parId = new Map(panier.lignes.map((l) => [String(l.id), l]));
		liste.querySelectorAll('.ligne-panier').forEach((li) => {
			const l = parId.get(li.dataset.id);
			if (!l) { li.remove(); return; }
			li.querySelector('output').textContent = l.quantite;
			li.querySelector('.ligne-panier__sous-total').textContent = l.sous_total_texte;
		});
		$('#recap-nombre').textContent = panier.nombre;
		$('#recap-total').textContent = panier.total_texte;
		majCompteur(panier.nombre);
		const vide = panier.lignes.length === 0;
		$('#panier').hidden = vide;
		$('#panier-vide').hidden = !vide;
	}

	liste.addEventListener('click', async (e) => {
		const li = e.target.closest('.ligne-panier');
		if (!li) return;
		const id = Number(li.dataset.id);
		const bouton = e.target.closest('button');
		if (!bouton) return;
		try {
			if (bouton.hasAttribute('data-retirer')) {
				li.classList.add('est-retire');
				afficher(await api('api/panier.php?action=retirer', { id }));
			} else if (bouton.dataset.qte) {
				const quantite = Number(li.querySelector('output').textContent) + Number(bouton.dataset.qte);
				if (quantite < 1) return;
				afficher(await api('api/panier.php?action=modifier', { id, quantite }));
			}
		} catch (err) {
			li.classList.remove('est-retire');
			notifier(err.message);
		}
	});

	$('#commander').addEventListener('click', async (e) => {
		const bouton = e.currentTarget;
		bouton.disabled = true;
		try {
			const commande = await api('api/panier.php?action=commander', {});
			$('#confirmation-ref').textContent = commande.reference;
			$('#confirmation-total').textContent = commande.total_texte;
			$('#panier').hidden = true;
			const confirmation = $('#confirmation');
			confirmation.hidden = false;
			confirmation.focus({ preventScroll: true });
			window.scrollTo({ top: 0, behavior: window.Volta.mouvementReduit.matches ? 'auto' : 'smooth' });
			majCompteur(0);
		} catch (err) {
			notifier(err.message);
			bouton.disabled = false;
		}
	});
})();
