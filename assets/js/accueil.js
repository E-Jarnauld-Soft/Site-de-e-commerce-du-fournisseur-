// Volta — page d'accueil : carrousel, Super deals (compte à rebours), une rangée par rayon,
// et « Pour vous » : meilleures ventes (par défaut), tout, nouveautés ou favoris (?vue=…).
(function () {
	'use strict';

	const { $, $$, echapper, favoris, carte, mouvementReduit } = window.Volta;
	const donnees = JSON.parse($('#donnees-accueil').textContent);
	const defiler = (el) => el.scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
	const pluriel = (n) => n + (n > 1 ? ' produits' : ' produit');

	/* ─── Carrousel ────────────────────────────────────────────── */
	const carrousel = $('[data-carrousel]');
	if (carrousel) {
		const diapos = $$('.carrousel__diapo', carrousel);
		const points = $$('[data-carrousel-point]', carrousel);
		let actuelle = 0;
		let minuterie = null;
		let enPause = false;                       // pause demandée (bouton, ou toucher l'écran)
		const boutonPause = $('[data-carrousel-pause]', carrousel);
		function montrer(n, garderFocus = false) {
			const focusDedans = garderFocus && diapos[actuelle].contains(document.activeElement);
			actuelle = (n + diapos.length) % diapos.length;
			diapos.forEach((d, i) => {
				const active = i === actuelle;
				d.classList.toggle('est-active', active);
				d.toggleAttribute('inert', !active);
				if (active) d.removeAttribute('aria-hidden'); else d.setAttribute('aria-hidden', 'true');
			});
			points.forEach((p, i) => { if (i === actuelle) p.setAttribute('aria-current', 'true'); else p.removeAttribute('aria-current'); });
			// La diapo quittée devient inerte : on garde le focus dans le carrousel.
			if (focusDedans) diapos[actuelle].querySelector('a').focus();
		}
		function pause(oui) {
			enPause = oui;
			boutonPause.setAttribute('aria-pressed', String(oui));
			boutonPause.setAttribute('aria-label', oui ? 'Reprendre le défilement' : 'Mettre en pause le défilement');
			if (oui) arreter(); else demarrer();
		}
		// Défilement automatique : jamais si l'utilisateur préfère moins de mouvement, en pause au survol et au focus.
		const demarrer = () => {
			arreter();
			if (!enPause && !mouvementReduit.matches && !document.hidden) minuterie = setInterval(() => montrer(actuelle + 1), 6000);
		};
		const arreter = () => { clearInterval(minuterie); minuterie = null; };
		$('[data-carrousel-precedent]', carrousel).addEventListener('click', () => { montrer(actuelle - 1); demarrer(); });
		$('[data-carrousel-suivant]', carrousel).addEventListener('click', () => { montrer(actuelle + 1); demarrer(); });
		points.forEach((p) => p.addEventListener('click', () => { montrer(Number(p.dataset.carrouselPoint)); demarrer(); }));
		carrousel.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowLeft') { montrer(actuelle - 1, true); demarrer(); }
			if (e.key === 'ArrowRight') { montrer(actuelle + 1, true); demarrer(); }
		});
		boutonPause.addEventListener('click', () => pause(!enPause));
		// Sur téléphone (pas de survol) : toucher le carrousel arrête le défilement.
		carrousel.addEventListener('touchstart', () => { if (!enPause) pause(true); }, { passive: true });
		if (mouvementReduit.matches) boutonPause.hidden = true;
		carrousel.addEventListener('mouseenter', arreter);
		carrousel.addEventListener('mouseleave', demarrer);
		carrousel.addEventListener('focusin', arreter);
		carrousel.addEventListener('focusout', (e) => { if (!carrousel.contains(e.relatedTarget)) demarrer(); });
		document.addEventListener('visibilitychange', () => (document.hidden ? arreter() : demarrer()));
		mouvementReduit.addEventListener?.('change', demarrer);
		demarrer();
	}

	/* ─── Super deals et compte à rebours ──────────────────────── */
	// L'horloge du téléphone peut être fausse : on se cale sur l'heure du serveur.
	const decalage = donnees.maintenant * 1000 - Date.now();
	const maintenant = () => Date.now() + decalage;
	let deals = donnees.deals;
	const rangeeDeals = $('#rangee-deals');
	const deux = (n) => String(n).padStart(2, '0');

	function afficherDeals() {
		deals = deals.filter((d) => d.deal_fin_ts * 1000 > maintenant());
		if (!deals.length) { $('#deals')?.remove(); return false; }
		rangeeDeals.innerHTML = deals.map((p, i) => carte(p, i, 'texte')).join('');
		return true;
	}
	function compteARebours() {
		if (!deals.length || !$('#compte-a-rebours')) return;
		const reste = Math.max(0, deals[0].deal_fin_ts * 1000 - maintenant());
		if (reste === 0) { if (afficherDeals()) compteARebours(); return; }
		const s = Math.floor(reste / 1000);
		const j = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
		$('#compte-a-rebours').textContent = j > 0 ? `Fin dans ${j} j ${deux(h)} h` : `Fin dans ${deux(h)} h ${deux(m)} min ${deux(s % 60)} s`;
	}
	if (rangeeDeals && afficherDeals()) {
		compteARebours();
		setInterval(compteARebours, 1000);
	}

	/* ─── Une rangée par rayon ─────────────────────────────────── */
	$('#rangees-rayons').innerHTML = donnees.rangees.map((r) => `
		<section class="section-accueil" aria-label="${echapper(r.rayon.nom)}">
			<div class="section-accueil__tete">
				<h2>${echapper(r.rayon.nom)}</h2>
				<a href="categorie.php?c=${encodeURIComponent(r.rayon.slug)}">Voir tout <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></a>
			</div>
			<div class="rangee-produits">${r.produits.map((p, i) => carte(p, i, 'texte')).join('')}</div>
		</section>`).join('');

	/* ─── « Pour vous » : ventes, tout, nouveautés, favoris ────── */
	const grille = $('#grille');
	const titre = $('#titre-catalogue');
	const sousTitre = $('#sous-titre-catalogue');
	const lienTout = $('#lien-tout');
	const VUES = ['ventes', 'tout', 'nouveautes', 'favoris'];
	const demandee = new URLSearchParams(location.search).get('vue');
	const etat = { vue: VUES.includes(demandee) ? demandee : 'ventes' };
	let produits = [];
	let ventes = [];

	function selection() {
		if (etat.vue === 'tout') return produits;
		if (etat.vue === 'nouveautes') return [...produits].sort((a, b) => b.id - a.id).slice(0, 10);
		if (etat.vue === 'favoris') return produits.filter((p) => favoris.has(p.id));
		return ventes.map((id) => produits.find((p) => p.id === id)).filter(Boolean);
	}
	function entete(n) {
		if (etat.vue === 'tout') return ['Tous nos produits', pluriel(n) + ' dans tous les rayons'];
		if (etat.vue === 'nouveautes') return ['Nouveautés', 'Les derniers produits arrivés chez JU TECH'];
		if (etat.vue === 'favoris') return ['Mes favoris', n ? pluriel(n) + ' mis de côté' : 'Touchez le cœur d\'un produit pour le retrouver ici'];
		return ['Pour vous', 'Les produits que nos clients commandent le plus'];
	}
	function afficher() {
		const liste = selection();
		const [t, st] = entete(liste.length);
		titre.textContent = t;
		sousTitre.textContent = st;
		lienTout.hidden = etat.vue === 'tout';
		grille.innerHTML = liste.length
			? liste.map((p, i) => carte(p, i, 'texte')).join('')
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

	grille.innerHTML = Array.from({ length: 5 }, () => `
		<div class="carte carte--squelette" aria-hidden="true">
			<div class="carte__visuel"></div>
			<div class="squelette-ligne"></div>
			<div class="squelette-ligne squelette-ligne--titre"></div>
		</div>`).join('');
	fetch('api/catalogue.php?action=accueil')
		.then((rep) => { if (!rep.ok) throw new Error(); return rep.json(); })
		.then((d) => {
			produits = d.produits;
			ventes = d.ventes;
			afficher();
			if (etat.vue !== 'ventes' || location.hash === '#catalogue') defiler($('#catalogue'));
		})
		.catch(() => { grille.innerHTML = '<p class="catalogue__vide">Le catalogue est momentanément indisponible.</p>'; });

	$$('[data-vue]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); changer(a.dataset.vue); }));
	// Les liens « Favoris » et « Nouveautés » (en-tête, barre du bas, volet) restent sur la page.
	$$('a[href="index.php?vue=favoris#catalogue"], a[href="index.php?vue=nouveautes#catalogue"]').forEach((a) => a.addEventListener('click', (e) => {
		e.preventDefault();
		changer(a.getAttribute('href').includes('favoris') ? 'favoris' : 'nouveautes');
	}));
	document.addEventListener('volta:favori', () => { if (etat.vue === 'favoris') afficher(); });
})();
