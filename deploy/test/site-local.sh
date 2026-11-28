#!/bin/bash

# Test du conteneur sur le Mac (Docker Desktop lancé), avant un push : construit l'image, la démarre comme en
# production (lecture seule, non-root, aucun privilège) sur http://127.0.0.1:8860, vérifie pages, redirections,
# erreurs et verrouillage du conteneur, puis arrête tout.

set -uo pipefail
cd "$(dirname "$0")/../.."

GREEN='\033[0;32m'
RED='\033[0;31m'
NC='\033[0m'
BASE=http://127.0.0.1:8860
FAILED=0

ok() { echo -e "${GREEN}✓${NC} $1"; }
ko() { echo -e "${RED}✗ $1${NC}"; FAILED=1; }

# check <chemin> <code attendu> [fin attendue de l'en-tête Location] [méthode]
check() {
  local out code location
  out=$(curl -s -o /dev/null --max-time 10 -X "${4:-GET}" -w '%{http_code} %{redirect_url}' "$BASE$1")
  code=${out%% *}
  location=${out#* }
  if [ "$code" != "$2" ]; then ko "${4:-GET} $1 → $code (attendu $2)"; return; fi
  if [ -n "${3:-}" ] && [[ "$location" != *"$3" ]]; then ko "$1 → $code $location (attendu …$3)"; return; fi
  ok "${4:-GET} $1 → $code${3:+ $location}"
}

echo "🔨 Construction et démarrage"
docker compose up -d --build --wait || { docker compose logs site --tail 30; docker compose down; exit 1; }
trap 'docker compose down > /dev/null 2>&1' EXIT

echo "🌐 Pages et redirections"
check / 200
check /piksy/ 200
check /piksy 308 /piksy/
check /piksy/privacy 200
check /piksy/privacy.html 200
check /donate/ 200
check /css/site.css 200
check /apps/piksy/privacy.html 301 /piksy/privacy.html
check /apps/simple-dart-club/ 301 /simple-dart-club/
check /apps 301 /
check /page-absente 404
check /piksy/page-absente 404
check /images/ 404
check /.env 404
check /Dockerfile 404
check /send_email.php 404
check / 405 "" POST

echo "🤖 Robots"
curl -s "$BASE/robots.txt" | grep -qx 'Disallow: /' && ok "robots.txt interdit tout" || ko "robots.txt sans « Disallow: / »"
for path in / /piksy/privacy.html /apps/piksy/ /page-absente /images/icons/piksy.png; do
  curl -sI "$BASE$path" | tr -d '\r' | grep -qi '^x-robots-tag: noindex, nofollow' \
    && ok "X-Robots-Tag noindex sur $path" || ko "X-Robots-Tag absent sur $path"
done
grep -c 'name="robots" content="noindex' $(find site -name '*.html') | grep -v ':1$' | grep . \
  && ko "pages sans balise robots (ci-dessus)" || ok "balise robots noindex sur chaque page"
BOT=$(curl -s -o /dev/null -w '%{http_code}' -A 'Mozilla/5.0 (compatible; GPTBot/1.2)' "$BASE/")
[ "$BOT" = 403 ] && ok "robot d'IA refusé (403)" || ko "robot d'IA → $BOT (attendu 403)"
BOT=$(curl -s -o /dev/null -w '%{http_code}' -A 'Mozilla/5.0 (compatible; ClaudeBot/1.0)' "$BASE/robots.txt")
[ "$BOT" = 200 ] && ok "robot d'IA : robots.txt reste lisible" || ko "robot d'IA sur robots.txt → $BOT (attendu 200)"

echo "🔒 Conteneur"
CID=$(docker compose ps -q site)
[ "$(docker inspect -f '{{.HostConfig.ReadonlyRootfs}}' "$CID")" = true ] && ok "système de fichiers en lecture seule" || ko "système de fichiers modifiable"
[ "$(docker inspect -f '{{.HostConfig.CapDrop}}' "$CID")" = "[ALL]" ] && ok "aucune capacité Linux" || ko "capacités : $(docker inspect -f '{{.HostConfig.CapDrop}}' "$CID")"
docker inspect -f '{{.HostConfig.SecurityOpt}}' "$CID" | grep -q 'no-new-privileges:true' && ok "no-new-privileges" || ko "no-new-privileges absent"
# docker top (format stable : UID en première colonne), pas docker compose top (colonne SERVICE en tête).
UIDS=$(docker top "$CID" | awk 'NR > 1 { print $1 }' | sort -u | tr '\n' ' ')
[ "$UIDS" = "65532 " ] && ok "Caddy tourne en utilisateur non-root (65532)" || ko "utilisateurs des processus : $UIDS"
docker compose exec -T site sh -c true > /dev/null 2>&1 && ko "un shell existe dans l'image" || ok "aucun shell dans l'image"
PAGE=$(curl -s "$BASE/")
grep -qiE 'google|recaptcha|<form' <<<"$PAGE" && ko "la page d'accueil charge encore un formulaire ou un script Google" || ok "page d'accueil sans formulaire ni script tiers"
grep -q 'mailto:contact@vnton.xyz' <<<"$PAGE" && ok "lien de contact mailto présent" || ko "lien de contact absent"

echo "📜 Journal du conteneur"
docker compose logs site --tail 5

if [ "$FAILED" -eq 0 ]; then echo -e "${GREEN}✓ Tout est bon.${NC}"; else echo -e "${RED}✗ Des vérifications ont échoué.${NC}"; exit 1; fi
