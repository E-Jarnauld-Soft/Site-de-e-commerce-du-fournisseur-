#!/usr/bin/env bash
# Parcours HTTP du panier, avec un vrai client connecté (créé puis effacé).
# Le serveur doit tourner :  php -S localhost:8000   puis :  bash tests/parcours_panier.sh
cd "$(dirname "$0")/.." || exit 1
BASE="${BASE:-http://localhost:8000}"
PHP="${PHP:-/c/xampp/php/php.exe}"
EMAIL="test.parcours@volta.test"
POTS=".test-pots-$$.txt"
echecs=0
verifier() { if [ "$1" = "0" ]; then echo "  OK    $2"; else echo "  ECHEC $2"; echecs=$((echecs + 1)); fi; }
nettoyer() { "$PHP" -r "require 'tests/outils.php'; nettoyer_client_test(\$conn, '$EMAIL');"; }
# json <fichier> <condition PHP sur $d>
json() { "$PHP" -r "\$d = json_decode(file_get_contents('$1'), true); exit(($2) ? 0 : 1);"; }
jeton() { curl -s -b "$POTS" -c "$POTS" "$BASE/index.php" | grep -o 'name="csrf" content="[^"]*"' | sed 's/.*content="//; s/"$//'; }
# poster <url> <json> <fichier de sortie> → affiche le code HTTP
poster() { curl -s -o "$3" -w '%{http_code}' -b "$POTS" -c "$POTS" -H "Content-Type: application/json" -H "X-CSRF: $CSRF" -X POST --data "$2" "$BASE/$1"; }
SORTIE=".test-sortie-$$.json"

nettoyer
echo "Panier (HTTP, client connecté)"
CSRF="$(jeton)"
poster "api/compte.php?action=inscription" "{\"prenom\":\"Test\",\"nom\":\"Parcours\",\"email\":\"$EMAIL\",\"mot_de_passe\":\"Secret-2027!\",\"telephone\":\"677000001\",\"adresse\":\"Bonamoussadi\",\"ville\":\"Douala\"}" "$SORTIE" > /dev/null
CSRF="$(jeton)"
[ -n "$CSRF" ]; verifier $? "le client de test est inscrit et connecté"

[ "$(poster "api/panier.php?action=ajouter" '{"id":17,"quantite":3}' "$SORTIE")" = "200" ]; verifier $? "ajout de 3 casques par l'API"
json "$SORTIE" '$d["nombre"] === 3 && $d["ajoute"]["quantite"] === 3'; verifier $? "la réponse compte 3 pièces et décrit l'article ajouté"
json "$SORTIE" 'count($d["suggestions"]) === 2 && !in_array(17, array_column($d["suggestions"], "id"), true)'; verifier $? "2 suggestions pour compléter, sans le produit ajouté"
[ "$(poster "api/panier.php?action=ajouter" '{"id":3}' "$SORTIE")" = "409" ]; verifier $? "un produit épuisé est refusé (409)"

[ "$(poster "api/panier.php?action=code" '{"code":"bienvenue10"}' "$SORTIE")" = "200" ]; verifier $? "le code BIENVENUE10 est accepté"
json "$SORTIE" '$d["code"] === "BIENVENUE10" && $d["remise_code"] === 11400 && $d["total"] === 102600'; verifier $? "10 % sur 114 000 → total 102 600"
curl -s -b "$POTS" "$BASE/panier.php" | grep -q "BIENVENUE10"; verifier $? "la page panier affiche le code gardé en session"
[ "$(poster "api/panier.php?action=code" '{"code":"NOEL2025"}' "$SORTIE")" = "422" ]; verifier $? "un code expiré est refusé (422)"
json "$SORTIE" '$d["erreur"] === "Ce code a expiré" && $d["panier"]["code"] === "BIENVENUE10"'; verifier $? "avec son message, et l'ancien code reste appliqué"
poster "api/panier.php?action=retirer_code" '{}' "$SORTIE" > /dev/null
json "$SORTIE" '$d["code"] === null && $d["total"] === 114000'; verifier $? "retirer le code rend le total plein"

nettoyer
rm -f "$POTS" "$SORTIE"
echo
[ $echecs -eq 0 ] && echo "Tous les tests passent." || echo "$echecs test(s) en échec."
exit $echecs
