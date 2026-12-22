#!/usr/bin/env bash
# Parcours HTTP du suivi, de l'administration et des avis (client, administrateur et produit de test, effacés à la fin).
# Le serveur doit tourner :  php -S localhost:8000   puis :  bash tests/parcours_suivi.sh
cd "$(dirname "$0")/.." || exit 1
BASE="${BASE:-http://localhost:8000}"
PHP="${PHP:-/c/xampp/php/php.exe}"
CLIENT="test.suivi.http@volta.test"
ADMIN="test.admin.http@volta.test"
PC=".test-pots-client-$$.txt"
PA=".test-pots-admin-$$.txt"
SORTIE=".test-sortie-$$.html"
echecs=0
verifier() { if [ "$1" = "0" ]; then echo "  OK    $2"; else echo "  ECHEC $2"; echecs=$((echecs + 1)); fi; }
sql() { "$PHP" -r "require 'tests/outils.php'; $1"; }
nettoyer() { sql "nettoyer_client_test(\$conn, '$CLIENT'); nettoyer_client_test(\$conn, '$ADMIN'); \$conn->query('DELETE FROM avis WHERE product_id = 9501'); \$conn->query('DELETE FROM cart WHERE p_id = 9501'); \$conn->query('DELETE FROM products WHERE product_id = 9501');"; }
jeton() { curl -s -b "$1" -c "$1" "$BASE/index.php" | grep -o 'name="csrf" content="[^"]*"' | sed 's/.*content="//; s/"$//'; }
poster() { curl -s -o "$SORTIE" -w '%{http_code}' -b "$1" -c "$1" -H "Content-Type: application/json" -H "X-CSRF: $(jeton "$1")" -X POST --data "$3" "$BASE/$2"; }
lire() { curl -s -o "$SORTIE" -w '%{http_code}' -b "$1" -c "$1" "$BASE/$2"; }
statut() { sql "echo \$conn->query(\"SELECT statut FROM commandes WHERE reference = '$REF'\")->fetch_row()[0];"; }
inscrire() { jeton "$1" > /dev/null; poster "$1" "api/compte.php?action=inscription" "{\"prenom\":\"Test\",\"nom\":\"Suivi\",\"email\":\"$2\",\"mot_de_passe\":\"Secret-2027!\",\"telephone\":\"677000004\",\"adresse\":\"Akwa\",\"ville\":\"Douala\"}" > /dev/null; }

nettoyer
sql "\$conn->query(\"INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_desc, product_image, product_keywords, product_stock) VALUES (9501, 204, 16, 'Produit test suivi', 45000, '', 'illustrations/mixeur.svg', '', 5)\");"
ZONE="$(sql "echo \$conn->query(\"SELECT id FROM zones_livraison WHERE quartier = 'Akwa'\")->fetch_row()[0];")"
inscrire "$PC" "$CLIENT"
inscrire "$PA" "$ADMIN"
poster "$PC" "api/panier.php?action=ajouter" '{"id":9501}' > /dev/null
poster "$PC" "api/commande.php?action=passer" "{\"nom\":\"Test Suivi\",\"telephone\":\"677000004\",\"mode_livraison\":\"domicile\",\"zone_id\":$ZONE,\"mode_paiement\":\"livraison\"}" > /dev/null
REF="$("$PHP" -r "echo json_decode(file_get_contents('$SORTIE'), true)['reference'] ?? '';")"

echo "Suivi (HTTP)"
[ -n "$REF" ]; verifier $? "une commande de test est passée"
[ "$(lire "$PC" "suivi.php?ref=$REF")" = "200" ]; verifier $? "le client ouvre le suivi de sa commande"
grep -q "Commande confirmée" "$SORTIE" && grep -q "Produit test suivi" "$SORTIE"; verifier $? "avec la première étape et ses articles"
[ "$(lire "$PA" "suivi.php?ref=$REF")" = "404" ]; verifier $? "un autre client reçoit une 404"
[ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/suivi.php?ref=$REF")" = "404" ]; verifier $? "un visiteur non connecté aussi"
lire "$PC" "commandes.php" > /dev/null
grep -q "suivi.php?ref=$REF" "$SORTIE"; verifier $? "« Mes commandes » mène au suivi"

echo "Administration (HTTP)"
[ "$(lire "$PA" "admin-commandes.php")" = "404" ]; verifier $? "un compte non administrateur reçoit une 404"
sql "\$conn->query(\"UPDATE user_info SET est_admin = 1 WHERE email = '$ADMIN'\");"
[ "$(lire "$PA" "admin-commandes.php")" = "200" ]; verifier $? "l'administrateur ouvre la page"
grep -q "$REF" "$SORTIE"; verifier $? "et y voit la commande du client"
[ "$(curl -s -o /dev/null -w '%{http_code}' -b "$PA" -c "$PA" --data "reference=$REF&statut=preparee&csrf=faux" "$BASE/admin-commandes.php")" = "403" ]; verifier $? "un changement sans jeton valide est refusé (403)"
[ "$(statut)" = "confirmee" ]; verifier $? "et le statut ne bouge pas"
CSRF="$(jeton "$PA")"
[ "$(curl -s -o /dev/null -w '%{http_code}' -b "$PA" -c "$PA" --data "reference=$REF&statut=preparee&note=Emballee&csrf=$CSRF" "$BASE/admin-commandes.php")" = "303" ]; verifier $? "un changement valide redirige (303)"
[ "$(statut)" = "preparee" ]; verifier $? "et la commande passe à « préparée »"
curl -s -o /dev/null -b "$PA" -c "$PA" --data "reference=$REF&statut=confirmee&csrf=$CSRF" "$BASE/admin-commandes.php"
[ "$(statut)" = "preparee" ]; verifier $? "un retour en arrière est ignoré"
[ "$(curl -s -o /dev/null -w '%{http_code}' -b "$PC" -c "$PC" --data "reference=$REF&statut=livree&csrf=$(jeton "$PC")" "$BASE/admin-commandes.php")" = "404" ]; verifier $? "un client ne peut pas changer un statut (404)"

echo "Avis (HTTP)"
[ "$(poster "$PC" "api/avis.php" '{"id":9501,"note":5,"texte":"Super"}')" = "422" ]; verifier $? "pas d'avis avant la livraison (422)"
curl -s -o /dev/null -b "$PA" -c "$PA" --data "reference=$REF&statut=livree&csrf=$CSRF" "$BASE/admin-commandes.php"
lire "$PC" "suivi.php?ref=$REF" > /dev/null
grep -q "Livrée" "$SORTIE" && grep -q "produit.php?id=9501#avis" "$SORTIE"; verifier $? "commande livrée : le suivi propose de donner son avis"
lire "$PC" "produit.php?id=9501" > /dev/null
grep -q 'id="form-avis"' "$SORTIE"; verifier $? "la fiche produit affiche le formulaire d'avis"
[ "$(poster "$PC" "api/avis.php" '{"id":9501,"note":5,"texte":"<b>Super</b> mixeur"}')" = "200" ]; verifier $? "l'avis est publié"
lire "$PA" "produit.php?id=9501" > /dev/null
grep -q "&lt;b&gt;Super&lt;/b&gt; mixeur" "$SORTIE"; verifier $? "il s'affiche sur la fiche, sans HTML interprété"
[ "$(poster "$PC" "api/avis.php" '{"id":9501,"note":4,"texte":"Encore"}')" = "422" ]; verifier $? "un second avis est refusé"

nettoyer
rm -f "$PC" "$PA" "$SORTIE"
echo
[ $echecs -eq 0 ] && echo "Tous les tests passent." || echo "$echecs test(s) en échec."
exit $echecs
