#!/usr/bin/env bash
# Parcours HTTP de la commande, avec un client et un produit de test (créés puis effacés).
# Le serveur doit tourner :  php -S localhost:8000   puis :  bash tests/parcours_commande.sh
cd "$(dirname "$0")/.." || exit 1
BASE="${BASE:-http://localhost:8000}"
PHP="${PHP:-/c/xampp/php/php.exe}"
EMAIL="test.commande.http@volta.test"
POTS=".test-pots-$$.txt"
SORTIE=".test-sortie-$$.json"
echecs=0
verifier() { if [ "$1" = "0" ]; then echo "  OK    $2"; else echo "  ECHEC $2"; echecs=$((echecs + 1)); fi; }
sql() { "$PHP" -r "require 'tests/outils.php'; $1"; }
nettoyer() { sql "nettoyer_client_test(\$conn, '$EMAIL'); \$conn->query('DELETE FROM cart WHERE p_id = 9301'); \$conn->query('DELETE FROM products WHERE product_id = 9301');"; }
json() { "$PHP" -r "\$d = json_decode(file_get_contents('$1'), true); exit(($2) ? 0 : 1);"; }
jeton() { curl -s -b "$POTS" -c "$POTS" "$BASE/index.php" | grep -o 'name="csrf" content="[^"]*"' | sed 's/.*content="//; s/"$//'; }
poster() { curl -s -o "$3" -w '%{http_code}' -b "$POTS" -c "$POTS" -H "Content-Type: application/json" -H "X-CSRF: $CSRF" -X POST --data "$2" "$BASE/$1"; }
lire() { curl -s -o "$2" -w '%{http_code}' -b "$POTS" -c "$POTS" "$BASE/$1"; }

nettoyer
sql "\$conn->query(\"INSERT INTO products (product_id, product_cat, product_brand, product_title, product_price, product_desc, product_image, product_keywords, product_stock) VALUES (9301, 204, 16, 'Produit test commande', 58000, '', 'illustrations/mixeur.svg', '', 5)\");"
ZONE="$(sql "echo \$conn->query(\"SELECT id FROM zones_livraison WHERE quartier = 'Bonamoussadi'\")->fetch_row()[0];")"

echo "Commande (HTTP)"
[ "$(lire "commande.php" "$SORTIE")" = "302" ]; verifier $? "un visiteur non connecté est renvoyé vers le panier"
CSRF="$(jeton)"
poster "api/compte.php?action=inscription" "{\"prenom\":\"Ngo\",\"nom\":\"Test\",\"email\":\"$EMAIL\",\"mot_de_passe\":\"Secret-2027!\",\"telephone\":\"677000003\",\"adresse\":\"Bonamoussadi\",\"ville\":\"Douala\"}" "$SORTIE" > /dev/null
CSRF="$(jeton)"
[ "$(lire "commande.php" "$SORTIE")" = "302" ]; verifier $? "un panier vide renvoie vers le panier"
poster "api/panier.php?action=ajouter" '{"id":9301}' "$SORTIE" > /dev/null
[ "$(lire "commande.php" "$SORTIE")" = "200" ]; verifier $? "la page commande s'ouvre avec un panier rempli"
grep -q "Bonamoussadi" "$SORTIE"; verifier $? "elle propose les quartiers de livraison"

lire "api/commande.php?action=calculer&mode_livraison=domicile&zone_id=$ZONE&mode_paiement=livraison&frais_livraison=5&total=1" "$SORTIE" > /dev/null
json "$SORTIE" '$d["frais_livraison"] === 0 && $d["total"] === 58000 && $d["erreurs"] === []'; verifier $? "calcul : 58 000 à Bonamoussadi, livraison offerte, montants du navigateur ignorés"
RELAIS="$(sql "echo \$conn->query(\"SELECT id FROM points_relais WHERE nom = 'JU TECH Akwa'\")->fetch_row()[0];")"
lire "api/commande.php?action=calculer&mode_livraison=relais&relais_id=$RELAIS&zone_id=$ZONE&mode_paiement=livraison" "$SORTIE" > /dev/null
json "$SORTIE" '$d["livraison_offerte"] === true && (int) $d["zone"]["frais"] === 1000'; verifier $? "calcul en point relais : l'API dit que la livraison à domicile serait offerte"
lire "api/commande.php?action=calculer&mode_livraison=domicile&zone_id=999999&mode_paiement=livraison" "$SORTIE" > /dev/null
json "$SORTIE" 'isset($d["erreurs"]["livraison"])'; verifier $? "calcul : un quartier inconnu est signalé"

[ "$(poster "api/commande.php?action=passer" "{\"nom\":\"Ngo Test\",\"telephone\":\"123\",\"mode_livraison\":\"domicile\",\"zone_id\":$ZONE,\"mode_paiement\":\"livraison\"}" "$SORTIE")" = "422" ]; verifier $? "un téléphone invalide est refusé (422)"
json "$SORTIE" 'isset($d["erreurs"]["telephone"])'; verifier $? "avec un message sur le téléphone"
[ "$(poster "api/commande.php?action=passer" "{\"nom\":\"Ngo Test\",\"telephone\":\"6 77 00 00 03\",\"repere\":\"Portail bleu\",\"mode_livraison\":\"domicile\",\"zone_id\":$ZONE,\"mode_paiement\":\"livraison\",\"total\":1}" "$SORTIE")" = "200" ]; verifier $? "la commande est passée"
REF="$("$PHP" -r "echo json_decode(file_get_contents('$SORTIE'), true)['reference'] ?? '';")"
json "$SORTIE" '$d["total"] === 58000 && str_starts_with($d["url"], "confirmation.php?ref=")'; verifier $? "total du serveur (58 000) et adresse de confirmation"

[ "$(lire "confirmation.php?ref=$REF" "$SORTIE")" = "200" ]; verifier $? "la page de confirmation s'ouvre"
[ -n "$REF" ] && grep -q "$REF" "$SORTIE"; verifier $? "elle affiche la référence"
[ "$(lire "confirmation.php?ref=JUT-000000-ABCDEF" "$SORTIE")" = "404" ]; verifier $? "une référence inconnue répond 404"
lire "commandes.php" "$SORTIE" > /dev/null
[ -n "$REF" ] && grep -q "$REF" "$SORTIE"; verifier $? "la commande apparaît dans « Mes commandes »"
curl -s -c "$POTS.autre" "$BASE/index.php" > /dev/null
[ -n "$REF" ] && [ "$(curl -s -o /dev/null -w '%{http_code}' -b "$POTS.autre" "$BASE/confirmation.php?ref=$REF")" = "404" ]; verifier $? "un autre visiteur ne voit pas la confirmation (404)"

nettoyer
rm -f "$POTS" "$POTS.autre" "$SORTIE"
echo
[ $echecs -eq 0 ] && echo "Tous les tests passent." || echo "$echecs test(s) en échec."
exit $echecs
