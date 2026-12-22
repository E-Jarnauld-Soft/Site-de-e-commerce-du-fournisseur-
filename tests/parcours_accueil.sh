#!/usr/bin/env bash
# En-tête, volet catalogue, pied de page et barre du bas : présents et identiques sur toutes les pages.
# Le serveur doit tourner :  php -S localhost:8000   puis :  bash tests/parcours_accueil.sh
cd "$(dirname "$0")/.." || exit 1
BASE="${BASE:-http://localhost:8000}"
SORTIE=".test-sortie-$$.html"
echecs=0
verifier() { if [ "$1" = "0" ]; then echo "  OK    $2"; else echo "  ECHEC $2"; echecs=$((echecs + 1)); fi; }
a() { grep -q -- "$1" "$SORTIE"; }

echo "En-tête et pied sur chaque page (HTTP)"
for page in "index.php" "categorie.php?c=electromenager" "categorie.php?q=samsung" "produit.php?id=29" "panier.php" "inscription.php"; do
	code="$(curl -s -o "$SORTIE" -w '%{http_code}' "$BASE/$page")"
	[ "$code" = "200" ] && ! a "Fatal error" && ! a "Warning:"; verifier $? "$page : répond sans erreur PHP"
	a 'class="bandeau"' && a 'Volta<small>CAMEROUN</small>' && a 'id="form-recherche"' && a 'id="micro"[^>]*hidden'; verifier $? "$page : bandeau, logo, recherche, micro caché par défaut"
	a 'Tout le catalogue' && a 'class="barre-rayons"' && a 'class="promo"'; verifier $? "$page : barre des rayons et ligne promo"
	a 'id="menu-catalogue"' && a '<details' && a 'categorie.php?c=refrigerateurs'; verifier $? "$page : volet catalogue avec rayons et sous-rayons"
	a 'class="garanties-bande"' && a 'class="pied"' && a 'class="nav-bas"'; verifier $? "$page : garanties, pied de page, barre du bas"
	! a 'class="bulle-wa"'; verifier $? "$page : pas de bulle WhatsApp sans numéro réglé"
	[ "$(grep -o 'data-nb-panier' "$SORTIE" | wc -l)" -eq 2 ]; verifier $? "$page : compteur du panier en haut et en bas"
done
rm -f "$SORTIE"
echo
[ $echecs -eq 0 ] && echo "Tous les tests passent." || echo "$echecs test(s) en échec."
exit $echecs
