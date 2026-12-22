#!/usr/bin/env bash
# Parcours HTTP du catalogue (API + page catégorie).
# Le serveur doit tourner :  php -S localhost:8000   puis :  bash tests/parcours_catalogue.sh
BASE="${BASE:-http://localhost:8000}"
PHP="${PHP:-/c/xampp/php/php.exe}"
echecs=0
verifier() { if [ "$1" = "0" ]; then echo "  OK    $2"; else echo "  ECHEC $2"; echecs=$((echecs + 1)); fi; }
code() { curl -s -o /dev/null -w '%{http_code}' "$1"; }
json() { curl -s "$1" | "$PHP" -r "\$d = json_decode(stream_get_contents(STDIN), true); exit(($2) ? 0 : 1);"; }

echo "Catalogue (HTTP)"
json "$BASE/api/catalogue.php?action=rayons" 'is_array($d) && count($d) === 8'; verifier $? "action=rayons renvoie les 8 rayons"
[ "$(code "$BASE/api/catalogue.php?action=liste&c=smartphones")" = "200" ]; verifier $? "action=liste&c=smartphones répond 200"
json "$BASE/api/catalogue.php?action=liste&c=smartphones" '$d["total"] >= 1 && $d["categorie"]["slug"] === "smartphones"'; verifier $? "la liste des smartphones contient des produits et sa catégorie"
json "$BASE/api/catalogue.php?action=liste&c=telephones-tablettes&marque%5B%5D=1&attr%5BM%C3%A9moire%5D%5B%5D=128%20Go" '$d["total"] === 1'; verifier $? "filtres dans l'adresse : Samsung + 128 Go dans Téléphones → 1 produit"
[ "$(code "$BASE/api/catalogue.php?action=liste&c=inconnu")" = "404" ]; verifier $? "une catégorie inconnue répond 404"
[ "$(code "$BASE/api/catalogue.php?action=liste&c=smartphones&page=abc&par_page=7&tri=xyz&prix_min=abc")" = "200" ]; verifier $? "des paramètres farfelus ne cassent pas l'API"
[ "$(code "$BASE/categorie.php?c=smartphones")" = "200" ]; verifier $? "la page catégorie répond 200"
curl -s "$BASE/categorie.php?c=smartphones" | grep -q "Smartphones"; verifier $? "la page affiche le nom de la catégorie"
[ "$(code "$BASE/categorie.php?c=inconnu")" = "404" ]; verifier $? "la page d'une catégorie inconnue répond 404"

echo
echo "Fiche produit (HTTP)"
[ "$(code "$BASE/produit.php?id=4")" = "200" ]; verifier $? "la fiche du produit 4 répond 200"
curl -s "$BASE/produit.php?id=4" | grep -q "Galaxy A15"; verifier $? "la fiche affiche le nom du produit"
[ "$(code "$BASE/produit.php?id=99999")" = "404" ]; verifier $? "un produit inconnu répond 404"
[ "$(code "$BASE/produit.php?id=abc")" = "404" ]; verifier $? "un identifiant illisible répond 404"
json "$BASE/api/catalogue.php?action=fiche&id=4" '$d["titre"] === "Galaxy A15" && count($d["lies"]) >= 1 && !in_array(4, array_column($d["lies"], "id"), true)'; verifier $? "action=fiche renvoie le produit et des produits liés, sans lui-même"
[ "$(code "$BASE/api/catalogue.php?action=fiche&id=99999")" = "404" ]; verifier $? "action=fiche d'un produit inconnu répond 404"

echo
[ $echecs -eq 0 ] && echo "Tous les tests passent." || echo "$echecs test(s) en échec."
exit $echecs
