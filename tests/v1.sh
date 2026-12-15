#!/bin/bash
# Test de non-regression de l'API v1 (TP webservice, partie 7).
#
# Usage :
#   tests/v1.sh save    enregistre les reponses de reference dans tests/reference/v1/
#   tests/v1.sh         compare les reponses actuelles a la reference (code de sortie 1 si difference)
#
# La base doit etre remise a zero avant chaque lancement (les identifiants crees en dependent) :
#   php database/migrate.php
# Ou laisser le script le faire : RESET_CMD="php database/migrate.php" tests/v1.sh
#
# Seuls le code HTTP et le corps sont compares : les en-tetes (ex. depreciation) peuvent changer.
# Les dates de voyage du jeu de demonstration dependent du jour : refaire "save" un autre jour.

MODE=${1:-check}
BASE=${BASE:-http://localhost:8000}
API=$BASE/api/v1
DIR=$(cd "$(dirname "$0")" && pwd)
REF=$DIR/reference/v1
OUT=$(mktemp -d)
JAR=$OUT/cookies.txt

if [ -n "$RESET_CMD" ]; then
    eval "$RESET_CMD" > /dev/null || { echo "Echec de la remise a zero de la base"; exit 2; }
fi

# Connexion par le formulaire du site (session + jeton CSRF), comme un navigateur.
connexion() {
    rm -f "$JAR"
    local token
    token=$(curl -s -c "$JAR" -b "$JAR" "$BASE/connexion" | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
    curl -s -o /dev/null -c "$JAR" -b "$JAR" -X POST "$BASE/connexion" \
        --data-urlencode "_csrf=$token" --data-urlencode "email=$1" --data-urlencode "password=Demo1234!"
}

# appel NOM METHODE CHEMIN [CORPS_JSON] : enregistre "HTTP <code>" puis le corps dans $OUT/NOM.txt
appel() {
    local nom=$1 methode=$2 chemin=$3 corps=$4 code
    if [ -n "$corps" ]; then
        code=$(curl -s -o "$OUT/body" -w '%{http_code}' -b "$JAR" -X "$methode" "$API$chemin" \
            -H 'Content-Type: application/json' -d "$corps")
    else
        code=$(curl -s -o "$OUT/body" -w '%{http_code}' -b "$JAR" -X "$methode" "$API$chemin")
    fi
    { echo "HTTP $code"; cat "$OUT/body"; echo; } > "$OUT/$nom.txt"
}

rm -f "$JAR"
appel 01_sans_session      GET    /reservations
connexion guichet@taxibrousse.mg
appel 02_liste             GET    /reservations
appel 03_une               GET    /reservations/1
appel 04_inexistante_404   GET    /reservations/99999
appel 05_route_inconnue    GET    /inconnu
appel 06_creation_201      POST   /reservations '{"client_id":3,"date_voy":"2026-12-24","lignes":[{"trajet_id":1,"places":2}]}'
appel 07_validation_400    POST   /reservations '{"client_id":"","date_voy":"24/12/2026","lignes":[]}'
appel 08_modification_200  PUT    /reservations/3 '{"client_id":3,"date_voy":"2026-12-26","statut":"confirmee"}'
appel 09_transition_403    PUT    /reservations/3 '{"client_id":3,"date_voy":"2026-12-26","statut":"annulee"}'
appel 10_suppression_403   DELETE /reservations/3
connexion gestionnaire@taxibrousse.mg
appel 11_suppression_204   DELETE /reservations/3
appel 12_supprimee_404     GET    /reservations/3

if [ "$MODE" = "save" ]; then
    mkdir -p "$REF"
    rm -f "$REF"/*.txt
    cp "$OUT"/[0-9]*.txt "$REF"/
    echo "Reference v1 enregistree dans $REF ($(ls "$REF" | wc -l) appels)."
    rm -rf "$OUT"
    exit 0
fi

ECHECS=0
for f in "$REF"/*.txt; do
    nom=$(basename "$f")
    if diff -q "$f" "$OUT/$nom" > /dev/null; then
        echo "OK      $nom"
    else
        echo "DIFFERE $nom"
        diff "$f" "$OUT/$nom"
        ECHECS=$((ECHECS + 1))
    fi
done
rm -rf "$OUT"
if [ $ECHECS -gt 0 ]; then
    echo "$ECHECS appel(s) v1 ont change."
    exit 1
fi
echo "v1 inchangee : tous les appels sont identiques a la reference."
