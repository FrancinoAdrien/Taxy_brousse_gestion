#!/bin/bash
# Tests de l'API v2 (TP webservice, partie 7) : chaque appel verifie le code HTTP attendu
# et la presence d'un extrait de la reponse. Code de sortie 1 si un test echoue.
#
# Usage : tests/v2.sh   (base remise a zero avant : php database/migrate.php,
#                        ou RESET_CMD="php database/migrate.php" tests/v2.sh)

BASE=${BASE:-http://localhost:8000}
API=$BASE/api/v2
OUT=$(mktemp -d)
JAR=$OUT/cookies.txt
ECHECS=0
TOTAL=0

if [ -n "$RESET_CMD" ]; then
    eval "$RESET_CMD" > /dev/null || { echo "Echec de la remise a zero de la base"; exit 2; }
fi

connexion() {
    rm -f "$JAR"
    local token
    token=$(curl -s -c "$JAR" -b "$JAR" "$BASE/connexion" | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
    curl -s -o /dev/null -c "$JAR" -b "$JAR" -X POST "$BASE/connexion" \
        --data-urlencode "_csrf=$token" --data-urlencode "email=$1" --data-urlencode "password=Demo1234!"
}

# verifie DESCRIPTION CODE_ATTENDU EXTRAIT_ATTENDU METHODE CHEMIN [CORPS_JSON]
verifie() {
    local description=$1 attendu=$2 extrait=$3 methode=$4 chemin=$5 corps=$6 code
    TOTAL=$((TOTAL + 1))
    if [ -n "$corps" ]; then
        code=$(curl -s -o "$OUT/body" -w '%{http_code}' -b "$JAR" -X "$methode" "$API$chemin" \
            -H 'Content-Type: application/json' -d "$corps")
    else
        code=$(curl -s -o "$OUT/body" -w '%{http_code}' -b "$JAR" -X "$methode" "$API$chemin")
    fi
    # Extrait vide = le corps doit etre vide (cas du 204).
    if [ -z "$extrait" ]; then
        contenu_ok=$([ ! -s "$OUT/body" ] && echo 1)
    else
        contenu_ok=$(grep -qF -- "$extrait" "$OUT/body" && echo 1)
    fi
    if [ "$code" = "$attendu" ] && [ -n "$contenu_ok" ]; then
        echo "OK     $description ($code)"
    else
        echo "ECHEC  $description : attendu $attendu contenant '$extrait', recu $code"
        cat "$OUT/body"; echo
        ECHECS=$((ECHECS + 1))
    fi
}

rm -f "$JAR"
verifie "Sans session : 401"             401 '"code":"NON_AUTHENTIFIE"'  GET /reservations
connexion guichet@taxibrousse.mg
verifie "Liste avec enveloppe data/meta" 200 '"meta":{"page":1,"limite":10,"total":2}' GET /reservations
verifie "Montant en objet"               200 '"montant":{"valeur":720000,"devise":"MGA"}' GET /reservations
verifie "Champ date renomme"             200 '"date_voyage":'             GET /reservations
verifie "Pagination limite=1 page=2"     200 '"meta":{"page":2,"limite":1,"total":2}' GET '/reservations?page=2&limite=1'
verifie "Filtre statut=confirmee"        200 '"total":1}'                 GET '/reservations?statut=confirmee'
verifie "Filtre sans resultat"           200 '"data":[]'                  GET '/reservations?statut=terminee'
verifie "Statut inconnu : 400"           400 '"champs":{"statut":'        GET '/reservations?statut=payee'
verifie "Limite trop grande : 400"       400 '"limite":'                  GET '/reservations?limite=500'
verifie "Detail avec lignes"             200 '"prix_unitaire":{"valeur":35000,"devise":"MGA"}' GET /reservations/1
verifie "Inexistante : 404"              404 '"code":"NON_TROUVE"'        GET /reservations/99999
verifie "Route inconnue : 404 JSON"      404 '"code":"ROUTE_INTROUVABLE"' GET /inconnu
verifie "Creation : 201"                 201 '"date_voyage":"2026-12-24"' POST /reservations '{"client_id":3,"date_voyage":"2026-12-24","lignes":[{"trajet_id":1,"places":2}]}'
verifie "Validation champ par champ"     400 '"champs":{"client_id":"obligatoire","date_voyage":"date au format AAAA-MM-JJ attendue","lignes":"au moins un trajet est obligatoire"}' POST /reservations '{"client_id":"","date_voyage":"24/12/2026","lignes":[]}'
verifie "Ancien nom de champ refuse"     400 '"date_voyage":"obligatoire"' POST /reservations '{"client_id":3,"date_voy":"2026-12-24","lignes":[{"trajet_id":1,"places":2}]}'
verifie "JSON invalide : 400"            400 '"code":"JSON_INVALIDE"'     POST /reservations '{oops'
verifie "Modification : 200"             200 '"statut":"confirmee"'       PUT /reservations/3 '{"client_id":3,"date_voyage":"2026-12-26","statut":"confirmee"}'
verifie "Transition refusee au role"     403 '"code":"ACCES_REFUSE"'      PUT /reservations/3 '{"client_id":3,"date_voyage":"2026-12-26","statut":"annulee"}'
verifie "Suppression refusee au role"    403 '"code":"ACCES_REFUSE"'      DELETE /reservations/3
connexion gestionnaire@taxibrousse.mg
verifie "Annulation par le gestionnaire" 200 '"statut":"annulee"'         PUT /reservations/3 '{"client_id":3,"date_voyage":"2026-12-26","statut":"annulee"}'
verifie "Statut final : 400"             400 '"code":"TRANSITION_INTERDITE"' PUT /reservations/3 '{"client_id":3,"date_voyage":"2026-12-26","statut":"confirmee"}'
verifie "Suppression : 204"              204 ''                           DELETE /reservations/3
verifie "Supprimee : 404"                404 '"code":"NON_TROUVE"'        GET /reservations/3

rm -rf "$OUT"
echo "$((TOTAL - ECHECS))/$TOTAL tests reussis."
[ $ECHECS -eq 0 ]
