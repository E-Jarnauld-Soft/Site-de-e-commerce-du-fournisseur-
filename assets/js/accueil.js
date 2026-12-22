// Volta — page d'accueil, fidèle à la maquette du thème 3.
// Le catalogue entier est chargé une fois ; la grille affiche ensuite au choix :
// meilleures ventes (par défaut), tout, nouveautés, favoris, un rayon ou une recherche.
(function () {
	'use strict';

	const { $, $$, echapper, notifier, ajouterAuPanier, mouvementReduit } = window.Volta;
	const svg = (traces, taille = 20) => `<svg width="${taille}" height="${taille}" viewBox="0 0 24 24" aria-hidden="true">${traces}</svg>`;
	const ICONE_PANIER = svg('<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.2"/>');
	const ICONE_COEUR = svg('<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>');
	const defiler = (el) => el.scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
	const sansAccents = (t) => String(t).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
	const pluriel = (n) => n + (n > 1 ? ' appareils' : ' appareil');

	const grille = $('#grille');
	const titre = $('#titre-catalogue');
	const sousTitre = $('#sous-titre-catalogue');
	const lienTout = $('#lien-tout');

	/* ─── Favoris : gardés dans ce navigateur ─────────────────── */
	const CLE_FAVORIS = 'volta-favoris';
	let favoris = new Set();
	try { favoris = new Set(JSON.parse(localStorage.getItem(CLE_FAVORIS) || '[]').map(Number)); } catch { /* liste illisible : on repart de zéro */ }
	const enregistrerFavoris = () => { try { localStorage.setItem(CLE_FAVORIS, JSON.stringify([...favoris])); } catch { /* navigation privée */ } };

	/* ─── État, repris de l'adresse (?vue=…&cat=…&q=…) ────────── */
	const url = new URLSearchParams(location.search);
	const etat = { vue: url.get('vue') || 'ventes', cat: url.get('cat') || '', q: url.get('q') || '' };
	let produits = [];
	let ventes = [];

	function selection() {
		if (etat.q) {
			const mots = sansAccents(etat.q).split(/\s+/).filter(Boolean);
			return produits.filter((p) => {
				const texte = sansAccents([p.titre, p.marque, p.categorie, p.mots, p.description].join(' '));
				return mots.every((m) => texte.includes(m)) && (!etat.cat || p.categorie === nomRayon(etat.cat));
			});
		}
		if (etat.cat) return produits.filter((p) => p.categorie === nomRayon(etat.cat));
		if (etat.vue === 'tout') return produits;
		if (etat.vue === 'nouveautes') return [...produits].sort((a, b) => b.id - a.id).slice(0, 8);
		if (etat.vue === 'favoris') return produits.filter((p) => favoris.has(p.id));
		return ventes.map((id) => produits.find((p) => p.id === id)).filter(Boolean);
	}

	function nomRayon(id) {
		return $(`#recherche-rayon option[value="${CSS.escape(String(id))}"]`)?.textContent ?? '';
	}

	function entete(n) {
		if (etat.q) return ['Résultats pour « ' + etat.q + ' »', pluriel(n) + (etat.cat ? ' dans « ' + nomRayon(etat.cat) + ' »' : '')];
		if (etat.cat) return [nomRayon(etat.cat), pluriel(n) + ', neufs et reconditionnés'];
		if (etat.vue === 'tout') return ['Tous nos produits', pluriel(n) + ', neufs et reconditionnés'];
		if (etat.vue === 'nouveautes') return ['Nouveautés', 'Les derniers appareils arrivés chez Volta'];
		if (etat.vue === 'favoris') return ['Mes favoris', n ? pluriel(n) + ' mis de côté' : 'Touchez le cœur d\'un produit pour le retrouver ici'];
		return ['Meilleures ventes', 'Les produits que nos clients commandent le plus'];
	}

	function carte(p, i) {
		const fav = favoris.has(p.id);
		return `
			<article class="carte" style="--i: ${Math.min(i, 8)}">
				<div class="carte__visuel">
					<img src="${echapper(p.image)}" alt="${echapper(p.titre)}" loading="lazy">
					<button type="button" class="carte__favori${fav ? ' est-favori' : ''}" data-favori="${p.id}" data-titre="${echapper(p.titre)}" aria-pressed="${fav}" aria-label="Ajouter ${echapper(p.titre)} aux favoris">${ICONE_COEUR}</button>
				</div>
				<div class="carte__infos">
					<span class="carte__cat">${echapper(p.categorie)}${p.etat === 'reconditionne' ? ' · Reconditionné' : ''}</span>
					<h3 class="carte__titre">${echapper(p.titre)}</h3>
				</div>
				<div class="carte__bas">
					<span class="carte__prix">${echapper(p.prix_texte)}</span>
					<button type="button" class="carte__ajout" data-ajout="${p.id}" data-titre="${echapper(p.titre)}" aria-label="Ajouter ${echapper(p.titre)} au panier">${ICONE_PANIER}</button>
				</div>
			</article>`;
	}

	function afficher() {
		const liste = selection();
		const [t, st] = entete(liste.length);
		titre.textContent = t;
		sousTitre.textContent = st;
		lienTout.hidden = etat.vue === 'tout' && !etat.cat && !etat.q;
		grille.innerHTML = liste.length
			? liste.map(carte).join('')
			: `<p class="catalogue__vide">${etat.vue === 'favoris' && !etat.q && !etat.cat ? 'Aucun favori pour le moment.' : 'Aucun appareil ne correspond à votre recherche.'}</p>`;
		$$('.rayons__lien').forEach((a) => a.classList.toggle('est-actif', a.dataset.cat === etat.cat));
		$('#recherche-rayon').value = etat.cat;

		const adresse = new URL(location.href);
		[['vue', etat.vue === 'ventes' ? '' : etat.vue], ['cat', etat.cat], ['q', etat.q]].forEach(([cle, val]) => {
			if (val) adresse.searchParams.set(cle, val); else adresse.searchParams.delete(cle);
		});
		history.replaceState(null, '', adresse);
	}

	function changer(nouveau, defilerVers = true) {
		Object.assign(etat, nouveau);
		if (!('q' in nouveau) || nouveau.q === '') $('#q').value = etat.q;
		afficher();
		if (defilerVers) defiler($('#catalogue'));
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

	/* ─── Rayons, liens « Tout voir », nouveautés, favoris ─────── */
	$$('.rayons__lien').forEach((a) => a.addEventListener('click', (e) => {
		e.preventDefault();
		changer({ cat: a.dataset.cat, q: '' });
	}));
	$('#recherche-rayon').addEventListener('change', (e) => changer({ cat: e.target.value }, false));
	$$('[data-vue]').forEach((a) => a.addEventListener('click', (e) => {
		e.preventDefault();
		changer({ vue: a.dataset.vue, cat: '', q: '' });
	}));
	$('#lien-favoris').addEventListener('click', (e) => {
		e.preventDefault();
		changer({ vue: 'favoris', cat: '', q: '' });
	});

	/* ─── Recherche de l'en-tête : filtre pendant la frappe ────── */
	let minuteur;
	$('#q').addEventListener('input', (e) => {
		clearTimeout(minuteur);
		minuteur = setTimeout(() => changer({ q: e.target.value.trim() }, false), 250);
	});
	$('#form-recherche').addEventListener('submit', (e) => {
		e.preventDefault();
		clearTimeout(minuteur);
		changer({ q: $('#q').value.trim() });
	});

	/* ─── Boutons des cartes : panier et favoris ───────────────── */
	grille.addEventListener('click', (e) => {
		const ajout = e.target.closest('[data-ajout]');
		if (ajout) { ajouterAuPanier(ajout.dataset.ajout, ajout.dataset.titre); return; }

		const bouton = e.target.closest('[data-favori]');
		if (!bouton) return;
		const id = Number(bouton.dataset.favori);
		const ajoute = !favoris.has(id);
		if (ajoute) favoris.add(id); else favoris.delete(id);
		enregistrerFavoris();
		notifier(bouton.dataset.titre + (ajoute ? ' ajouté aux favoris' : ' retiré des favoris'));
		if (etat.vue === 'favoris' && !etat.cat && !etat.q) { afficher(); return; }
		bouton.classList.toggle('est-favori', ajoute);
		bouton.setAttribute('aria-pressed', String(ajoute));
	});
})();
