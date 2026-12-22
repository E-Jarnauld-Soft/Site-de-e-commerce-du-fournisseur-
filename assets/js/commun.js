// Volta — code partagé par toutes les pages (chargé avant le script propre à la page).
// Expose window.Volta : { $, $$, echapper, notifier, api, ajouterAuPanier, majCompteur, mouvementReduit, connecte, favoris, carte }.
(function () {
	'use strict';

	const $ = (sel, racine = document) => racine.querySelector(sel);
	const $$ = (sel, racine = document) => Array.from(racine.querySelectorAll(sel));
	const mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)');
	const connecte = document.body.dataset.connecte === '1';

	const echapper = (texte) => String(texte).replace(/[&<>"']/g, (c) => ({
		'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
	}[c]));

	/* ─── Notification ─────────────────────────────────────── */
	const toast = $('#toast');
	let minuteurToast;
	function notifier(message) {
		$('#toast-texte').textContent = message;
		toast.classList.add('est-visible');
		clearTimeout(minuteurToast);
		minuteurToast = setTimeout(() => toast.classList.remove('est-visible'), 3200);
	}

	/* ─── Appels aux API JSON, avec le jeton anti-CSRF ─────── */
	let jetonCsrf = $('meta[name="csrf"]').content;
	async function api(url, donnees) {
		const options = donnees === undefined
			? { headers: { 'Accept': 'application/json' } }
			: { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': jetonCsrf }, body: JSON.stringify(donnees) };
		const rep = await fetch(url, options);
		const corps = await rep.json().catch(() => ({}));
		if (corps.csrf) jetonCsrf = corps.csrf;            // nouveau jeton après connexion
		if (!rep.ok) {
			const err = new Error(corps.erreur || 'Une erreur est survenue, réessayez.');
			err.statut = rep.status;
			err.details = corps;
			throw err;
		}
		return corps;
	}

	/* ─── Panneau du compte ────────────────────────────────── */
	const boutonCompte = $('#ouvrir-compte');
	const panneau = $('#panneau-compte');
	function basculerCompte(ouvrir) {
		const ouvert = ouvrir ?? panneau.hidden;
		panneau.hidden = !ouvert;
		boutonCompte.setAttribute('aria-expanded', String(ouvert));
		if (ouvert) (panneau.querySelector('input, a, button'))?.focus();
	}
	boutonCompte.addEventListener('click', () => basculerCompte());
	document.addEventListener('click', (e) => {
		if (!panneau.hidden && !e.target.closest('.compte')) basculerCompte(false);
	});
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && !panneau.hidden) { basculerCompte(false); boutonCompte.focus(); }
	});

	if (!connecte) {
		panneau.addEventListener('submit', async (e) => {
			e.preventDefault();
			const erreur = $('#erreur-connexion');
			const bouton = panneau.querySelector('[type="submit"]');
			erreur.textContent = '';
			bouton.disabled = true;
			try {
				await api('api/compte.php?action=connexion', { email: $('#email').value, mot_de_passe: $('#password').value });
				// On reste sur la page : la recharger affiche le prénom et le vrai panier.
				const [apres, qteApres] = String(sessionStorage.getItem('volta-apres-connexion') || '').split(':');
				sessionStorage.removeItem('volta-apres-connexion');
				if (apres) {
					await api('api/panier.php?action=ajouter', { id: Number(apres), quantite: Number(qteApres) || 1 }).catch(() => {});
				}
				window.location.reload();
			} catch (err) {
				erreur.textContent = err.message;
				bouton.disabled = false;
			}
		});
	} else {
		$('#deconnexion').addEventListener('click', async () => {
			try { await api('api/compte.php?action=deconnexion', {}); } finally { window.location.href = 'index.php'; }
		});
	}

	/* ─── Panier ───────────────────────────────────────────── */
	const compteur = $('#nb-panier');
	function majCompteur(nombre) {
		compteur.textContent = nombre;
		compteur.classList.remove('rebond');
		void compteur.offsetWidth;                         // relance l'animation
		compteur.classList.add('rebond');
	}

	async function ajouterAuPanier(id, titre, quantite = 1) {
		if (!connecte) {
			// On retient le produit et sa quantité : ils seront ajoutés juste après la connexion.
			sessionStorage.setItem('volta-apres-connexion', `${Number(id)}:${Number(quantite) || 1}`);
			notifier(`Connectez-vous pour ajouter « ${titre} » à votre panier.`);
			window.scrollTo({ top: 0, behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
			setTimeout(() => basculerCompte(true), mouvementReduit.matches ? 0 : 500);
			return;
		}
		try {
			const panier = await api('api/panier.php?action=ajouter', { id: Number(id), quantite: Number(quantite) || 1 });
			majCompteur(panier.nombre);
			notifier(quantite > 1 ? `${quantite} × ${titre} ajoutés au panier` : `${titre} ajouté au panier`);
		} catch (err) {
			notifier(err.message);
		}
	}

	/* ─── Favoris : gardés dans ce navigateur ─────────────── */
	const CLE_FAVORIS = 'volta-favoris';
	const favoris = new Set();
	try { JSON.parse(localStorage.getItem(CLE_FAVORIS) || '[]').map(Number).forEach((id) => favoris.add(id)); } catch { /* liste illisible : on repart de zéro */ }
	const enregistrerFavoris = () => { try { localStorage.setItem(CLE_FAVORIS, JSON.stringify([...favoris])); } catch { /* navigation privée */ } };

	/* ─── Carte produit (accueil, catégories) ──────────────── */
	const svg = (traces, taille = 20) => `<svg width="${taille}" height="${taille}" viewBox="0 0 24 24" aria-hidden="true">${traces}</svg>`;
	const ICONE_PANIER = svg('<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.2"/>');
	const ICONE_COEUR = svg('<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>');

	/** HTML d'une carte. bouton : 'icone' (accueil) ou 'texte' (« Ajouter au panier », page catégorie). */
	function carte(p, i = 0, bouton = 'icone') {
		const fav = favoris.has(p.id);
		const titre = echapper(p.titre);
		const epuise = p.en_stock === false;
		const ajout = bouton === 'texte'
			? `<button type="button" class="bouton bouton--plein carte__ajout-texte" data-ajout="${p.id}" data-titre="${titre}"${epuise ? ' disabled' : ''}>${ICONE_PANIER}${epuise ? 'Épuisé' : 'Ajouter au panier'}</button>`
			: `<button type="button" class="carte__ajout" data-ajout="${p.id}" data-titre="${titre}" aria-label="Ajouter ${titre} au panier"${epuise ? ' disabled' : ''}>${ICONE_PANIER}</button>`;
		return `
			<article class="carte${bouton === 'texte' ? ' carte--rayon' : ''}" style="--i: ${Math.min(i, 8)}">
				<div class="carte__visuel">
					${p.remise_pct ? `<span class="carte__remise">-${p.remise_pct} %</span>` : ''}
					<a href="produit.php?id=${p.id}" class="carte__lien-image" tabindex="-1" aria-hidden="true"><img src="${echapper(p.image)}" alt="" loading="lazy"></a>
					<button type="button" class="carte__favori${fav ? ' est-favori' : ''}" data-favori="${p.id}" data-titre="${titre}" aria-pressed="${fav}" aria-label="Ajouter ${titre} aux favoris">${ICONE_COEUR}</button>
				</div>
				<div class="carte__infos">
					<span class="carte__cat">${echapper(p.categorie)}${p.etat === 'reconditionne' ? ' · Reconditionné' : p.etat === 'occasion' ? ' · Occasion' : ''}</span>
					<h3 class="carte__titre"><a href="produit.php?id=${p.id}">${titre}</a></h3>
				</div>
				<div class="carte__bas">
					<span class="carte__prix">${echapper(p.prix_texte)}${p.ancien_prix_texte ? `<s class="carte__ancien">${echapper(p.ancien_prix_texte)}</s>` : ''}</span>
					${bouton === 'texte' ? '' : ajout}
				</div>
				${bouton === 'texte' ? ajout : ''}
			</article>`;
	}

	// Boutons des cartes, où qu'elles soient : panier et favoris.
	// Un changement de favori est annoncé par l'événement « volta:favori » (l'accueil s'en sert).
	document.addEventListener('click', (e) => {
		const boutonAjout = e.target.closest('[data-ajout]');
		if (boutonAjout) { ajouterAuPanier(boutonAjout.dataset.ajout, boutonAjout.dataset.titre); return; }
		const boutonFavori = e.target.closest('[data-favori]');
		if (!boutonFavori) return;
		const id = Number(boutonFavori.dataset.favori);
		const ajoute = !favoris.has(id);
		if (ajoute) favoris.add(id); else favoris.delete(id);
		enregistrerFavoris();
		notifier(boutonFavori.dataset.titre + (ajoute ? ' ajouté aux favoris' : ' retiré des favoris'));
		boutonFavori.classList.toggle('est-favori', ajoute);
		boutonFavori.setAttribute('aria-pressed', String(ajoute));
		document.dispatchEvent(new CustomEvent('volta:favori', { detail: { id, ajoute } }));
	});

	/* ─── Apparition au défilement ─────────────────────────── */
	const observateur = new IntersectionObserver((entrees) => {
		entrees.forEach((entree) => {
			if (entree.isIntersecting) {
				entree.target.classList.add('est-visible');
				observateur.unobserve(entree.target);
			}
		});
	}, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
	$$('.reveal').forEach((el) => observateur.observe(el));

	window.Volta = { $, $$, echapper, notifier, api, ajouterAuPanier, majCompteur, mouvementReduit, connecte, favoris, carte };
})();
