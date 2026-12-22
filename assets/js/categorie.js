// Volta — page catégorie : filtres avec compteurs, étiquettes, tri, 40/80/100 par page, pagination.
// L'adresse de la page EST l'état : on la modifie (history.replaceState) puis on la transmet
// telle quelle à api/catalogue.php?action=liste. Une recherche filtrée se partage donc par simple lien.
(function () {
	'use strict';

	const { $, echapper, carte, mouvementReduit } = window.Volta;
	const ETATS = { neuf: 'Neuf', reconditionne: 'Reconditionné', occasion: 'Occasion' };
	const fcfa = (n) => Number(n).toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ') + ' FCFA';
	const pluriel = (n) => n + (n > 1 ? ' produits' : ' produit');

	const grille = $('#grille');
	const contenu = $('#filtres-contenu');
	const etiquettes = $('#etiquettes');
	const pagination = $('#pagination');
	const nb = $('#cat-nb');
	const params = new URLSearchParams(location.search);
	let numeroRequete = 0;

	const estFiltre = (cle) => ['marque[]', 'etat[]', 'prix_min', 'prix_max', 'dispo'].includes(cle) || /^attr\[.+\]\[\]$/.test(cle);
	const filtresActifs = () => [...params.keys()].some(estFiltre);

	function majAdresse() {
		const adresse = new URL(location.href);
		adresse.search = params.toString();
		history.replaceState(null, '', adresse);
	}

	/** Coche ou décoche une valeur d'un groupe à choix multiples (marque[], etat[], attr[…][]). */
	function basculer(cle, valeur, coche) {
		const autres = params.getAll(cle).filter((v) => v !== valeur);
		params.delete(cle);
		autres.forEach((v) => params.append(cle, v));
		if (coche) params.append(cle, valeur);
	}

	/* ─── Chargement ───────────────────────────────────────────── */
	async function charger({ garderPage = false } = {}) {
		if (!garderPage) params.delete('page');
		majAdresse();
		const numero = ++numeroRequete;                       // seule la dernière réponse compte
		grille.setAttribute('aria-busy', 'true');
		try {
			const rep = await fetch('api/catalogue.php?action=liste&' + params.toString(), { headers: { 'Accept': 'application/json' } });
			if (!rep.ok) throw new Error();
			const donnees = await rep.json();
			if (numero !== numeroRequete) return;
			if (donnees.page > 1) params.set('page', donnees.page); else params.delete('page');
			majAdresse();
			afficher(donnees);
		} catch {
			if (numero === numeroRequete) grille.innerHTML = '<p class="catalogue__vide">Le catalogue est momentanément indisponible.</p>';
		} finally {
			if (numero === numeroRequete) grille.removeAttribute('aria-busy');
		}
	}

	/* ─── Affichage ────────────────────────────────────────────── */
	function afficher(d) {
		nb.textContent = pluriel(d.total);
		grille.innerHTML = d.items.length
			? d.items.map((p, i) => carte(p, i, 'texte')).join('')
			: `<div class="catalogue__vide"><p>Aucun produit ne correspond à ces filtres.</p>${filtresActifs() ? '<button type="button" class="bouton bouton--secondaire" data-tout-effacer>Tout effacer</button>' : ''}</div>`;
		afficherFiltres(d.facettes);
		afficherEtiquettes(d.facettes);
		afficherPagination(d.page, d.pages);
		$('#tri').value = params.get('tri') || 'ventes';
		$('#par-page').value = String(d.par_page);
	}

	function bloc(titre, cle, options) {
		const choisies = params.getAll(cle);
		const lignes = options
			.filter((o) => o.nb > 0 || choisies.includes(String(o.valeur)))
			.map((o) => {
				const coche = choisies.includes(String(o.valeur));
				return `<label class="filtre"><input type="checkbox" data-cle="${echapper(cle)}" value="${echapper(o.valeur)}"${coche ? ' checked' : ''}><span class="filtre__nom">${echapper(o.libelle)}</span><span class="filtre__nb">${o.nb}</span></label>`;
			});
		return lignes.length ? `<fieldset class="filtres__bloc"><legend>${echapper(titre)}</legend>${lignes.join('')}</fieldset>` : '';
	}

	function afficherFiltres(f) {
		// Le contenu est reconstruit à chaque réponse : on rend le focus à la case qui l'avait.
		const actif = document.activeElement;
		const repere = actif && contenu.contains(actif) ? (actif.id ? '#' + actif.id : `[data-cle="${CSS.escape(actif.dataset.cle || '')}"][value="${CSS.escape(actif.value)}"]`) : null;

		const prixMin = params.get('prix_min') || '';
		const prixMax = params.get('prix_max') || '';
		contenu.innerHTML = `
			<fieldset class="filtres__bloc">
				<legend>Prix (FCFA)</legend>
				<div class="prix">
					<label>Min<input type="number" id="prix-min" inputmode="numeric" min="0" step="500" placeholder="${f.prix.min}" value="${echapper(prixMin)}"></label>
					<label>Max<input type="number" id="prix-max" inputmode="numeric" min="0" step="500" placeholder="${f.prix.max}" value="${echapper(prixMax)}"></label>
					<button type="button" class="bouton bouton--secondaire prix__ok" id="appliquer-prix">OK</button>
				</div>
				<p class="filtres__aide">De ${fcfa(f.prix.min)} à ${fcfa(f.prix.max)}</p>
			</fieldset>
			${bloc('Marque', 'marque[]', f.marques.map((m) => ({ valeur: m.id, libelle: m.nom, nb: m.nb })))}
			${Object.entries(f.attributs).map(([nom, valeurs]) => bloc(nom, `attr[${nom}][]`, valeurs.map((v) => ({ valeur: v.valeur, libelle: v.valeur, nb: v.nb })))).join('')}
			${bloc('État', 'etat[]', f.etats.map((e) => ({ valeur: e.valeur, libelle: ETATS[e.valeur] || e.valeur, nb: e.nb })))}
			<fieldset class="filtres__bloc">
				<legend>Disponibilité</legend>
				<label class="filtre"><input type="checkbox" data-cle="dispo" value="1"${params.get('dispo') === '1' ? ' checked' : ''}><span class="filtre__nom">En stock uniquement</span></label>
			</fieldset>`;
		if (repere) contenu.querySelector(repere)?.focus();
	}

	function afficherEtiquettes(f) {
		const noms = Object.fromEntries(f.marques.map((m) => [String(m.id), m.nom]));
		const liste = [];
		for (const [cle, valeur] of params) {
			if (cle === 'marque[]') liste.push([cle, valeur, noms[valeur] || 'Marque']);
			else if (cle === 'etat[]') liste.push([cle, valeur, ETATS[valeur] || valeur]);
			else if (/^attr\[.+\]\[\]$/.test(cle)) liste.push([cle, valeur, cle.slice(5, -3) + ' : ' + valeur]);
			else if (cle === 'dispo') liste.push([cle, valeur, 'En stock']);
			else if (cle === 'prix_min') liste.push([cle, valeur, 'Dès ' + fcfa(valeur)]);
			else if (cle === 'prix_max') liste.push([cle, valeur, 'Jusqu\'à ' + fcfa(valeur)]);
		}
		etiquettes.innerHTML = liste.map(([cle, valeur, texte]) =>
			`<button type="button" class="etiquette" data-retirer="${echapper(cle)}" data-valeur="${echapper(valeur)}" aria-label="Retirer le filtre ${echapper(texte)}">${echapper(texte)}<span aria-hidden="true">×</span></button>`
		).join('') + (liste.length ? '<button type="button" class="etiquettes__tout" data-tout-effacer>Tout effacer</button>' : '');
	}

	function afficherPagination(page, pages) {
		if (pages <= 1) { pagination.innerHTML = ''; return; }
		const numeros = [...new Set([1, page - 1, page, page + 1, pages])].filter((n) => n >= 1 && n <= pages).sort((a, b) => a - b);
		let html = `<button type="button" class="pagination__bouton" data-page="${page - 1}"${page === 1 ? ' disabled' : ''} aria-label="Page précédente">‹</button>`;
		numeros.forEach((n, i) => {
			if (i > 0 && n - numeros[i - 1] > 1) html += '<span class="pagination__trou" aria-hidden="true">…</span>';
			html += `<button type="button" class="pagination__bouton${n === page ? ' est-actif' : ''}" data-page="${n}"${n === page ? ' aria-current="page"' : ''} aria-label="Page ${n}">${n}</button>`;
		});
		html += `<button type="button" class="pagination__bouton" data-page="${page + 1}"${page === pages ? ' disabled' : ''} aria-label="Page suivante">›</button>`;
		pagination.innerHTML = html;
	}

	/* ─── Interactions ─────────────────────────────────────────── */
	contenu.addEventListener('change', (e) => {
		const caseFiltre = e.target.closest('input[type="checkbox"][data-cle]');
		if (!caseFiltre) return;
		if (caseFiltre.dataset.cle === 'dispo') {
			if (caseFiltre.checked) params.set('dispo', '1'); else params.delete('dispo');
		} else {
			basculer(caseFiltre.dataset.cle, caseFiltre.value, caseFiltre.checked);
		}
		charger();
	});

	function appliquerPrix() {
		[['prix_min', '#prix-min'], ['prix_max', '#prix-max']].forEach(([cle, champ]) => {
			const valeur = parseInt($(champ).value, 10);
			if (Number.isFinite(valeur) && valeur >= 0) params.set(cle, valeur); else params.delete(cle);
		});
		charger();
	}
	contenu.addEventListener('click', (e) => { if (e.target.closest('#appliquer-prix')) appliquerPrix(); });
	contenu.addEventListener('keydown', (e) => {
		if (e.key === 'Enter' && e.target.matches('#prix-min, #prix-max')) { e.preventDefault(); appliquerPrix(); }
	});

	document.addEventListener('click', (e) => {
		const retirer = e.target.closest('[data-retirer]');
		if (retirer) {
			const cle = retirer.dataset.retirer;
			if (cle.endsWith('[]')) basculer(cle, retirer.dataset.valeur, false); else params.delete(cle);
			charger();
			return;
		}
		if (e.target.closest('[data-tout-effacer]')) {
			[...params.keys()].filter(estFiltre).forEach((cle) => params.delete(cle));
			charger();
		}
	});

	$('#tri').addEventListener('change', (e) => {
		if (e.target.value === 'ventes') params.delete('tri'); else params.set('tri', e.target.value);
		charger();
	});
	$('#par-page').addEventListener('change', (e) => {
		if (e.target.value === '40') params.delete('par_page'); else params.set('par_page', e.target.value);
		charger();
	});

	pagination.addEventListener('click', (e) => {
		const bouton = e.target.closest('[data-page]');
		if (!bouton || bouton.disabled) return;
		params.set('page', bouton.dataset.page);
		charger({ garderPage: true });
		$('.page-cat__tete').scrollIntoView({ behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
	});

	/* ─── Volet des filtres (écrans étroits) ───────────────────── */
	const ouvrir = $('#ouvrir-filtres');
	function volet(ouvert) {
		document.body.classList.toggle('filtres-ouverts', ouvert);
		ouvrir.setAttribute('aria-expanded', String(ouvert));
		if (ouvert) $('#fermer-filtres').focus(); else ouvrir.focus();
	}
	ouvrir.addEventListener('click', () => volet(true));
	$('#fermer-filtres').addEventListener('click', () => volet(false));
	$('#voir-resultats').addEventListener('click', () => volet(false));
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && document.body.classList.contains('filtres-ouverts')) volet(false);
	});

	/* ─── Démarrage ────────────────────────────────────────────── */
	grille.innerHTML = Array.from({ length: 8 }, () => `
		<div class="carte carte--squelette" aria-hidden="true">
			<div class="carte__visuel"></div>
			<div class="squelette-ligne"></div>
			<div class="squelette-ligne squelette-ligne--titre"></div>
		</div>`).join('');
	charger({ garderPage: true });
})();
