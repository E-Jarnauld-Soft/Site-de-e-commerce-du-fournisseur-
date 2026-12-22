#!/usr/bin/env bash
# Lance les trois suites de tests PHP ; échoue si l'une échoue.
#   bash tests/tout.sh
cd "$(dirname "$0")/.." || exit 1
PHP="${PHP:-/c/xampp/php/php.exe}"
statut=0
for suite in catalogue auth panier commande suivi accueil; do
    echo "── $suite"
    "$PHP" "tests/${suite}_test.php" | grep -v '^  OK ' || true
    "$PHP" "tests/${suite}_test.php" > /dev/null || statut=1
done
[ $statut -eq 0 ] && echo "TOUTES LES SUITES PASSENT" || echo "AU MOINS UNE SUITE ÉCHOUE"
exit $statut
