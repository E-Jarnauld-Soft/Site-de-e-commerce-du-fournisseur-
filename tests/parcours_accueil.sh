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
	a 'class="bandeau"' && a 'src="assets/img/logo/jutech-logo.png" alt="JU TECH SARL"' && a 'id="form-recherche"' && a 'id="micro"[^>]*hidden'; verifier $? "$page : bandeau, logo, recherche, micro caché par défaut"
	a 'Tout le catalogue' && a 'class="barre-rayons"' && a 'class="promo"'; verifier $? "$page : barre des rayons et ligne promo"
	a 'id="menu-catalogue"' && a '<details' && a 'categorie.php?c=refrigerateurs'; verifier $? "$page : volet catalogue avec rayons et sous-rayons"
	a 'class="garanties-bande"' && a 'class="pied"' && a 'class="nav-bas"'; verifier $? "$page : garanties, pied de page, barre du bas"
	! grep -q "Volta" "$SORTIE" && a '<title>[^<]*JU TECH'; verifier $? "$page : plus aucun « Volta » visible, titre au nom de JU TECH"
	! a 'class="bulle-wa"'; verifier $? "$page : pas de bulle WhatsApp sans numéro réglé"
	[ "$(grep -o 'data-nb-panier' "$SORTIE" | wc -l)" -eq 2 ]; verifier $? "$page : compteur du panier en haut et en bas"
done

echo "Page d'accueil (HTTP)"
PHP="${PHP:-/c/xampp/php/php.exe}"
sql() { "$PHP" -r "require 'tests/outils.php'; $1"; }
sql "\$conn->query('DELETE FROM products WHERE product_id IN (9701, 9702)'); \$conn->query(\"INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_old_price, product_desc, product_image, product_keywords, product_stock, product_deal_fin) VALUES (9701, 1, 16, 'Deal expire test', 50000, 70000, '', 'x.svg', '', 5, DATE_SUB(NOW(), INTERVAL 1 MINUTE)), (9702, 1, 16, 'Deal en cours test', 50000, 70000, '', 'x.svg', '', 5, DATE_ADD(NOW(), INTERVAL 1 HOUR))\");"
curl -s -o "$SORTIE" "$BASE/index.php"
[ "$(grep -o 'class="carrousel__diapo' "$SORTIE" | wc -l)" -eq 3 ]; verifier $? "carrousel de 3 bannières"
a 'data-carrousel-precedent' && a 'data-carrousel-point'; verifier $? "avec flèches et points"
a 'data-carrousel-pause' && a 'aria-label="Mettre en pause le défilement"' && a 'role="region" aria-roledescription="carrousel"'; verifier $? "avec un bouton pause (WCAG 2.2.2) et un rôle de région"
grep -q '<h1 class="visuellement-cache"' "$SORTIE" && ! grep -q '<h1 class="carrousel__titre"' "$SORTIE"; verifier $? "le titre principal de la page reste hors du carrousel"
[ "$(grep -o 'class="rond"' "$SORTIE" | wc -l)" -eq 12 ]; verifier $? "12 ronds de catégories"
a 'id="deals"' && a 'id="compte-a-rebours"'; verifier $? "section Super deals avec compte à rebours"
deals() { "$PHP" -r "preg_match('#<script type=\"application/json\" id=\"donnees-accueil\">(.*?)</script>#s', file_get_contents('$SORTIE'), \$m); echo implode(',', array_column(json_decode(\$m[1] ?? '{}', true)['deals'] ?? [], 'id'));"; }
LISTE=",$(deals),"
[[ "$LISTE" == *",9702,"* ]]; verifier $? "un deal en cours est proposé"
[[ "$LISTE" != *",9701,"* && "$LISTE" != ",," ]]; verifier $? "un deal expiré n'est jamais proposé"
[ "$(grep -o '"rayon":{' "$SORTIE" | wc -l)" -ge 6 ]; verifier $? "une rangée par rayon"
a 'class="marques"' && a 'marque%5B%5D='; verifier $? "les marques mènent au catalogue filtré"
a 'id="grille"' && a 'id="catalogue"'; verifier $? "« Pour vous » garde les vues ventes / nouveautés / favoris"
! a 'vitrine'; verifier $? "l'ancien hero a disparu"
sql "\$conn->query('DELETE FROM products WHERE product_id IN (9701, 9702)');"

rm -f "$SORTIE"
echo
[ $echecs -eq 0 ] && echo "Tous les tests passent." || echo "$echecs test(s) en échec."
exit $echecs
