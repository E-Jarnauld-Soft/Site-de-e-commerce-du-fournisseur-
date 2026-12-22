// Volta — page d'accueil, fidèle à la maquette du thème 3.
// Le catalogue entier est chargé une fois ; la grille affiche ensuite au choix :
// meilleures ventes (par défaut), tout, nouveautés ou favoris.
// Les rayons et la recherche mènent à la page catégorie (categorie.php).
(function () {
	'use strict';

	const { $, $$, favoris, carte, mouvementReduit } = window.Volta;
	const defiler = (el) => el.scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
	const pluriel = (n) => n + (n > 1 ? ' produits' : ' produit');

	const grille = $('#grille');
	const titre = $('#titre-catalogue');
	const sousTitre = $('#sous-titre-catalogue');
	const lienTout = $('#lien-tout');

	/* ─── État, repris de l'adresse (?vue=…) ──────────────────── */
	const VUES = ['ventes', 'tout', 'nouveautes', 'favoris'];
	const demandee = new URLSearchParams(location.search).get('vue');
	const etat = { vue: VUES.includes(demandee) ? demandee : 'ventes' };
	let produits = [];
	let ventes = [];

	function selection() {
		if (etat.vue === 'tout') return produits;
		if (etat.vue === 'nouveautes') return [...produits].sort((a, b) => b.id - a.id).slice(0, 8);
		if (etat.vue === 'favoris') return produits.filter((p) => favoris.has(p.id));
		return ventes.map((id) => produits.find((p) => p.id === id)).filter(Boolean);
	}

	function entete(n) {
		if (etat.vue === 'tout') return ['Tous nos produits', pluriel(n) + ' dans tous les rayons'];
		if (etat.vue === 'nouveautes') return ['Nouveautés', 'Les derniers produits arrivés chez Volta'];
		if (etat.vue === 'favoris') return ['Mes favoris', n ? pluriel(n) + ' mis de côté' : 'Touchez le cœur d\'un produit pour le retrouver ici'];
		return ['Meilleures ventes', 'Les produits que nos clients commandent le plus'];
	}

	function afficher() {
		const liste = selection();
		const [t, st] = entete(liste.length);
		titre.textContent = t;
		sousTitre.textContent = st;
		lienTout.hidden = etat.vue === 'tout';
		grille.innerHTML = liste.length
			? liste.map((p, i) => carte(p, i)).join('')
			: `<p class="catalogue__vide">${etat.vue === 'favoris' ? 'Aucun favori pour le moment.' : 'Aucun produit pour le moment.'}</p>`;

		const adresse = new URL(location.href);
		if (etat.vue === 'ventes') adresse.searchParams.delete('vue'); else adresse.searchParams.set('vue', etat.vue);
		history.replaceState(null, '', adresse);
	}

	function changer(vue) {
		etat.vue = vue;
		afficher();
		defiler($('#catalogue'));
	}

	/* ─── Chargement ───────────────────────────────────────────── */
	grille.innerHTML = Array.from({ length: 4 }, () => `
		<div class="carte carte--squelette" aria-hidden="true">
			<div class="carte__visuel"></div>
			<div class="squelette-ligne"></div>
			<div class="squelette-ligne squelette-ligne--titre"></div>
		</div>`).join('');

	fetch('api/catalogue.php?action=accueil')
		.then((rep) => { if (!rep.ok) throw new Error(); return rep.json(); })
		.then((donnees) => { produits = donnees.produits; ventes = donnees.ventes; afficher(); })
		.catch(() => { grille.innerHTML = '<p class="catalogue__vide">Le catalogue est momentanément indisponible.</p>'; });

	/* ─── Liens « Tout voir », nouveautés, favoris ─────────────── */
	$$('[data-vue]').forEach((a) => a.addEventListener('click', (e) => {
		e.preventDefault();
		changer(a.dataset.vue);
	}));
	$('#lien-favoris').addEventListener('click', (e) => {
		e.preventDefault();
		changer('favoris');
	});

	// Un favori retiré disparaît aussitôt de la vue « Mes favoris ».
	document.addEventListener('volta:favori', () => { if (etat.vue === 'favoris') afficher(); });
})();
