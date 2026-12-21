// Volta — page d'inscription.  Les règles de validation vivent côté serveur
// (includes/auth.php) : on affiche simplement les erreurs renvoyées champ par champ.
(function () {
	'use strict';
	const { $, api } = window.Volta;
	const form = $('#form-inscription');

	function effacerErreurs() {
		form.querySelectorAll('.champ__erreur').forEach((p) => { p.textContent = ''; });
		form.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
		$('#erreur-generale').textContent = '';
	}

	form.addEventListener('submit', async (e) => {
		e.preventDefault();
		effacerErreurs();
		const bouton = form.querySelector('[type="submit"]');
		bouton.disabled = true;
		const donnees = Object.fromEntries(new FormData(form));
		try {
			await api('api/compte.php?action=inscription', donnees);
			const apres = sessionStorage.getItem('volta-apres-connexion');
			sessionStorage.removeItem('volta-apres-connexion');
			if (apres) await api('api/panier.php?action=ajouter', { id: Number(apres) }).catch(() => {});
			window.location.href = apres ? 'panier.php' : 'index.php#catalogue';
		} catch (err) {
			const erreurs = err.details?.erreurs;
			if (erreurs) {
				let premier = null;
				for (const [champ, message] of Object.entries(erreurs)) {
					const zone = $('#erreur-' + champ);
					if (zone) zone.textContent = message;
					const input = form.querySelector(`[name="${champ}"]`);
					if (input) { input.setAttribute('aria-invalid', 'true'); premier ??= input; }
				}
				premier?.focus();
			} else {
				$('#erreur-generale').textContent = err.message;
			}
			bouton.disabled = false;
		}
	});
})();
