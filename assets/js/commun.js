// Volta — code partagé par toutes les pages (chargé avant le script propre à la page).
// Expose window.Volta : { $, $$, echapper, notifier, api, ajouterAuPanier, majCompteur, mouvementReduit }.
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
		toast.textContent = message;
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

	/* ─── En-tête qui se densifie au défilement ────────────── */
	const entete = $('#entete');
	const majEntete = () => entete.classList.toggle('est-defile', window.scrollY > 40);
	window.addEventListener('scroll', majEntete, { passive: true });
	majEntete();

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
				const apres = sessionStorage.getItem('volta-apres-connexion');
				sessionStorage.removeItem('volta-apres-connexion');
				if (apres) {
					await api('api/panier.php?action=ajouter', { id: Number(apres) }).catch(() => {});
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

	async function ajouterAuPanier(id, titre) {
		if (!connecte) {
			// On retient le produit : il sera ajouté juste après la connexion.
			sessionStorage.setItem('volta-apres-connexion', String(id));
			notifier(`Connectez-vous pour ajouter « ${titre} » à votre panier.`);
			window.scrollTo({ top: 0, behavior: mouvementReduit.matches ? 'auto' : 'smooth' });
			setTimeout(() => basculerCompte(true), mouvementReduit.matches ? 0 : 500);
			return;
		}
		try {
			const panier = await api('api/panier.php?action=ajouter', { id: Number(id) });
			majCompteur(panier.nombre);
			notifier(`« ${titre} » est dans votre panier.`);
		} catch (err) {
			notifier(err.message);
		}
	}

	/* ─── Curseur ──────────────────────────────────────────── */
	const curseur = $('.curseur');
	if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
		let cx = 0, cy = 0, px = 0, py = 0, actif = false;
		document.addEventListener('mousemove', (e) => {
			cx = e.clientX; cy = e.clientY;
			if (!actif) { actif = true; px = cx; py = cy; curseur.classList.add('est-actif'); suivre(); }
			curseur.classList.toggle('est-sur-lien', !!e.target.closest('a, button, select, input, .tuile'));
		});
		document.addEventListener('mouseleave', () => { curseur.classList.remove('est-actif'); actif = false; });
		function suivre() {
			if (!actif) return;
			// Le cercle rattrape la souris avec un léger retard (interpolation).
			const k = mouvementReduit.matches ? 1 : 0.18;
			px += (cx - px) * k; py += (cy - py) * k;
			curseur.style.transform = `translate(${px}px, ${py}px)`;
			requestAnimationFrame(suivre);
		}
	}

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

	window.Volta = { $, $$, echapper, notifier, api, ajouterAuPanier, majCompteur, mouvementReduit, connecte };
})();
