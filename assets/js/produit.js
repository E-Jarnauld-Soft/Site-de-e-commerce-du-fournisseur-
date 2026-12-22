// Volta — fiche produit : vignettes, quantité (1 à 10), ajout au panier, onglets, produits liés.
(function () {
	'use strict';

	const { $, $$, ajouterAuPanier, carte } = window.Volta;
	const QTE_MAX = 10;

	/* ─── Vignettes : changent la grande image ─────────────────── */
	const principale = $('#image-principale');
	$$('.fiche__vignette').forEach((vignette) => vignette.addEventListener('click', () => {
		principale.src = vignette.dataset.image;
		$$('.fiche__vignette').forEach((v) => {
			v.classList.toggle('est-active', v === vignette);
			v.setAttribute('aria-pressed', String(v === vignette));
		});
	}));

	/* ─── Quantité ─────────────────────────────────────────────── */
	const champ = $('#quantite');
	const borner = (n) => Math.min(QTE_MAX, Math.max(1, Number.parseInt(n, 10) || 1));
	const regler = (n) => {
		champ.value = borner(n);
		$('#moins').disabled = Number(champ.value) <= 1;
		$('#plus').disabled = Number(champ.value) >= QTE_MAX;
	};
	$('#moins').addEventListener('click', () => regler(Number(champ.value) - 1));
	$('#plus').addEventListener('click', () => regler(Number(champ.value) + 1));
	champ.addEventListener('change', () => regler(champ.value));
	regler(1);

	const bouton = $('#ajouter-fiche');
	bouton.addEventListener('click', () => ajouterAuPanier(bouton.dataset.id, bouton.dataset.titre, borner(champ.value)));

	/* ─── Onglets (flèches gauche/droite, Début, Fin) ──────────── */
	const onglets = $$('[role="tab"]');
	function ouvrirOnglet(onglet, focus = true) {
		onglets.forEach((o) => {
			const actif = o === onglet;
			o.setAttribute('aria-selected', String(actif));
			o.tabIndex = actif ? 0 : -1;
			$('#' + o.getAttribute('aria-controls')).hidden = !actif;
		});
		if (focus) onglet.focus();
	}
	onglets.forEach((onglet, i) => {
		onglet.addEventListener('click', () => ouvrirOnglet(onglet));
		onglet.addEventListener('keydown', (e) => {
			const cible = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: onglets.length - 1 }[e.key];
			if (cible === undefined) return;
			e.preventDefault();
			ouvrirOnglet(onglets[(cible + onglets.length) % onglets.length]);
		});
	});
	// « (N avis) » sous le titre ouvre l'onglet des avis.
	$$('[data-ouvrir-onglet]').forEach((lien) => lien.addEventListener('click', (e) => {
		e.preventDefault();
		const onglet = $('#tab-' + lien.dataset.ouvrirOnglet);
		ouvrirOnglet(onglet);
		onglet.scrollIntoView({ block: 'center' });
	}));

	/* ─── Produits liés ────────────────────────────────────────── */
	const donnees = $('#donnees-lies');
	if (donnees) {
		const lies = JSON.parse(donnees.textContent);
		$('#lies').innerHTML = lies.map((p, i) => carte(p, i, 'texte')).join('');
	}
})();
