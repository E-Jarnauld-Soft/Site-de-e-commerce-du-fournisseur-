// Volta — page d'accueil : mur 3D du hero, catalogue filtrable, aperçu produit.
// Les outils communs (notification, API, panier…) viennent de commun.js.
(function () {
	'use strict';

	const { $, $$, echapper, notifier, ajouterAuPanier, mouvementReduit } = window.Volta;

	const ICONE_SAC = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>';

	/* ─── Recherche depuis l'en-tête ───────────────────────── */
	$('#ouvrir-recherche').addEventListener('click', (e) => {
		e.preventDefault();
		$('#catalogue').scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
		setTimeout(() => $('#q').focus({ preventScroll: true }), mouvementReduit.matches ? 0 : 700);
	});

	/* ─── Mur 3D : il suit la souris ───────────────────────── */
	const hero = $('#hero');
	const inclinaison = $('#mur-inclinaison');
	let image = 0;
	hero.addEventListener('mousemove', (e) => {
		if (mouvementReduit.matches) return;
		cancelAnimationFrame(image);
		image = requestAnimationFrame(() => {
			const r = hero.getBoundingClientRect();
			const x = (e.clientX - r.left) / r.width - 0.5;
			const y = (e.clientY - r.top) / r.height - 0.5;
			inclinaison.style.setProperty('--rx', (x * 8).toFixed(2) + 'deg');
			inclinaison.style.setProperty('--ry', (-y * 6).toFixed(2) + 'deg');
		});
	});
	hero.addEventListener('mouseleave', () => {
		inclinaison.style.setProperty('--rx', '0deg');
		inclinaison.style.setProperty('--ry', '0deg');
	});

	/* ─── Catalogue ────────────────────────────────────────── */
	const etat = { page: 1, cat: '', brand: '', q: '', sort: '' };
	const grille = $('#grille');
	const pagination = $('#pagination');
	const resultat = $('#resultat');
	let requeteEnCours = null;

	function squelettes(n) {
		grille.innerHTML = Array.from({ length: n }, () => `
			<div class="carte carte--squelette" aria-hidden="true">
				<div class="carte__visuel"></div>
				<div class="squelette-ligne"></div>
				<div class="squelette-ligne squelette-ligne--titre"></div>
			</div>`).join('');
	}

	function carte(p, i) {
		return `
			<article class="carte" style="--i: ${i}">
				<button type="button" class="carte__visuel" data-apercu="${p.id}" aria-label="Aperçu : ${echapper(p.titre)}">
					<img src="${echapper(p.image)}" alt="" loading="lazy">
					${p.etat === 'reconditionne' ? '<span class="carte__badge">Reconditionné</span>' : ''}
					<span class="carte__voir">Aperçu</span>
				</button>
				<div>
					<span class="carte__cat">${echapper(p.categorie)} · ${echapper(p.marque)}</span>
					<h3 class="carte__titre">${echapper(p.titre)}</h3>
					<div class="carte__bas">
						<span class="carte__prix">${echapper(p.prix_texte)}</span>
						<button type="button" class="carte__ajout" data-ajout="${p.id}" data-titre="${echapper(p.titre)}" aria-label="Ajouter ${echapper(p.titre)} au panier">${ICONE_SAC}</button>
					</div>
				</div>
			</article>`;
	}

	async function charger() {
		squelettes(6);
		const params = new URLSearchParams({ action: 'produits' });
		Object.entries(etat).forEach(([cle, val]) => { if (val !== '' && val !== null) params.set(cle, val); });
		requeteEnCours?.abort();
		requeteEnCours = new AbortController();
		try {
			const rep = await fetch('api/catalogue.php?' + params, { signal: requeteEnCours.signal });
			const donnees = await rep.json();
			resultat.textContent = donnees.total + (donnees.total > 1 ? ' appareils' : ' appareil');
			grille.innerHTML = donnees.items.length
				? donnees.items.map(carte).join('')
				: '<p class="galerie__vide">Aucun appareil ne correspond à votre recherche.</p>';
			pagination.innerHTML = donnees.pages > 1
				? Array.from({ length: donnees.pages }, (_, k) => k + 1).map((n) =>
					`<button type="button" data-page="${n}"${n === donnees.page ? ' aria-current="page"' : ''}>${n}</button>`).join('')
				: '';
		} catch (err) {
			if (err.name !== 'AbortError') {
				grille.innerHTML = '<p class="galerie__vide">Le catalogue est momentanément indisponible.</p>';
			}
		}
	}

	function choisirFiltre(groupe, valeur) {
		const cle = groupe === 'cat' ? 'cat' : 'brand';
		etat[cle] = valeur;
		etat.page = 1;
		$$(`[data-${cle}]`, $('.filtres')).forEach((b) => {
			const actif = b.dataset[cle] === String(valeur);
			b.classList.toggle('est-actif', actif);
			b.setAttribute('aria-pressed', String(actif));
		});
		charger();
	}

	$('.filtres').addEventListener('click', (e) => {
		const b = e.target.closest('.filtre');
		if (!b) return;
		if ('cat' in b.dataset) choisirFiltre('cat', b.dataset.cat);
		else choisirFiltre('brand', b.dataset.brand);
	});

	$$('[data-filtre-cat]').forEach((b) => b.addEventListener('click', () => {
		choisirFiltre('cat', b.dataset.filtreCat);
		$('#catalogue').scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
	}));

	$('#tri').addEventListener('change', (e) => { etat.sort = e.target.value; etat.page = 1; charger(); });

	let minuteurRecherche;
	$('#q').addEventListener('input', (e) => {
		clearTimeout(minuteurRecherche);
		minuteurRecherche = setTimeout(() => { etat.q = e.target.value.trim(); etat.page = 1; charger(); }, 300);
	});
	$('#form-recherche').addEventListener('submit', (e) => {
		e.preventDefault();
		clearTimeout(minuteurRecherche);
		etat.q = $('#q').value.trim(); etat.page = 1; charger();
	});

	pagination.addEventListener('click', (e) => {
		const b = e.target.closest('[data-page]');
		if (!b) return;
		etat.page = Number(b.dataset.page);
		charger();
		$('#catalogue').scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
	});

	/* ─── Panier : délégué à commun.js ────────────────────── */
	grille.addEventListener('click', (e) => {
		const ajout = e.target.closest('[data-ajout]');
		if (ajout) { ajouterAuPanier(ajout.dataset.ajout, ajout.dataset.titre); return; }
		const apercu = e.target.closest('[data-apercu]');
		if (apercu) ouvrirApercu(apercu.dataset.apercu);
	});

	/* ─── Aperçu produit (élément <dialog>) ────────────────── */
	const dialogue = $('#apercu');
	let produitAffiche = null;
	async function ouvrirApercu(id) {
		try {
			const rep = await fetch('api/catalogue.php?action=produit&id=' + encodeURIComponent(id));
			if (!rep.ok) throw new Error();
			const p = await rep.json();
			produitAffiche = p;
			$('#apercu-image').src = p.image;
			$('#apercu-image').alt = p.titre;
			$('#apercu-cat').textContent = p.categorie;
			$('#apercu-titre').textContent = p.titre;
			$('#apercu-marque').textContent = p.marque + (p.etat === 'reconditionne' ? ' · Reconditionné, testé et garanti 12 mois' : ' · Neuf, garanti 12 mois');
			$('#apercu-desc').textContent = p.description;
			$('#apercu-prix').textContent = p.prix_texte;
			dialogue.showModal();
		} catch {
			notifier('Impossible d\'afficher ce produit pour le moment.');
		}
	}
	$('#apercu-fermer').addEventListener('click', () => dialogue.close());
	dialogue.addEventListener('click', (e) => { if (e.target === dialogue) dialogue.close(); });
	$('#apercu-ajout').addEventListener('click', () => {
		dialogue.close();
		if (produitAffiche) ajouterAuPanier(produitAffiche.id, produitAffiche.titre);
	});

	charger();
})();
