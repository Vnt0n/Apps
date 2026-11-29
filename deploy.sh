#!/bin/bash

# Mise en production, SUR LE VPS (~/Apps/deploy.sh), comme ~/Outils/deploy.sh :
# récupère le code (git pull), construit l'image, relance le conteneur, met à jour le bloc Caddy s'il a changé,
# vérifie que le site répond, puis fait le ménage. Site 100 % statique : aucun secret, aucun fichier propre au VPS.
# Avec ton utilisateur, jamais `sudo ./deploy.sh` (git tournerait en root). sudo est demandé pour Docker (ton utilisateur
# n'est pas dans le groupe docker, qui équivaut à root sans mot de passe) et pour copier le bloc Caddy quand il a changé.

set -euo pipefail

# Le site est servi sur apps.<domaine> (même argument que la ligne d'import du Caddyfile).
DOMAIN=vnton.xyz

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

fail() {
  echo -e "${RED}❌ $1${NC}"
  exit 1
}
cd "$(dirname "$0")"
# Mot de passe sudo oublié à la sortie, même en cas d'erreur.
trap 'sudo -k' EXIT

# En root, git créerait des fichiers que ton utilisateur ne peut plus modifier.
[ "$(id -u)" -ne 0 ] || fail "À lancer avec ton utilisateur, sans sudo."
[ -d .git ] || fail "Ce dossier n'est pas un clone git du projet : rien à récupérer."

echo -e "${GREEN}📥 Récupération du code${NC}"
BEFORE=$(git rev-parse HEAD)
git pull --ff-only
if [ "$(git rev-parse HEAD)" != "$BEFORE" ]; then
  # Ce qui part en production : un commit que tu ne reconnais pas doit t'alerter.
  git --no-pager log --oneline --no-decorate "$BEFORE..HEAD"
  # Ce script vient de changer : c'est sa nouvelle version qui fait le déploiement.
  if ! git diff --quiet "$BEFORE" HEAD -- deploy.sh; then
    echo -e "${GREEN}🔁 deploy.sh mis à jour : relance avec sa nouvelle version${NC}"
    exec ./deploy.sh
  fi
fi

echo -e "${GREEN}🔨 Construction de l'image${NC}"
sudo docker compose build site

echo -e "${GREEN}🚀 Redémarrage${NC}"
# Seul un conteneur dont l'image ou la config a changé est recréé. --wait : échoue s'il reste malsain.
sudo docker compose up -d --remove-orphans --wait

# Bloc Caddy : /etc/caddy appartient à root, d'où sudo, seulement quand le fichier a changé.
# Un bloc refusé par Caddy ne doit pas rester en place : au prochain démarrage (reboot), Caddy échouerait et
# tous les sites tomberaient. L'ancien est donc gardé (apps.caddy.prev) pour être remis en cas de refus.
if ! cmp -s deploy/caddy/apps.caddy /etc/caddy/apps.caddy; then
  echo -e "${GREEN}🌐 Mise à jour du bloc Caddy${NC}"
  PREVIOUS=
  if [ -f /etc/caddy/apps.caddy ]; then
    PREVIOUS=/etc/caddy/apps.caddy.prev
    sudo cp /etc/caddy/apps.caddy "$PREVIOUS"
  fi
  sudo cp deploy/caddy/apps.caddy /etc/caddy/apps.caddy
  if ! sudo systemctl reload caddy; then
    if [ -n "$PREVIOUS" ]; then sudo cp "$PREVIOUS" /etc/caddy/apps.caddy; else sudo rm /etc/caddy/apps.caddy; fi
    fail "Caddy refuse le nouveau bloc : remis comme avant, tes sites tournent toujours. Détails : sudo journalctl -u caddy -n 30 --no-pager"
  fi
fi

if ! grep -qE '^[[:space:]]*import[[:space:]]+apps\.caddy[[:space:]]' /etc/caddy/Caddyfile 2>/dev/null; then
  echo -e "${YELLOW}⚠️  Site pas encore publié : /etc/caddy/Caddyfile n'importe pas apps.caddy. Une fois pour toutes :${NC}"
  # Commande à copier telle quelle : ses \n doivent rester littéraux.
  # shellcheck disable=SC2028
  echo "   printf '\nimport apps.caddy %s\n' $DOMAIN | sudo tee -a /etc/caddy/Caddyfile && sudo systemctl reload caddy"
else
  CODE=$(curl -s -o /dev/null --max-time 15 -w '%{http_code}' "https://apps.$DOMAIN/" || true)
  case "$CODE" in
    200) echo -e "${GREEN}🌍 https://apps.$DOMAIN répond.${NC}" ;;
    *) echo -e "${YELLOW}⚠️  https://apps.$DOMAIN répond $CODE (DNS ou certificat pas encore prêts ?).${NC}" ;;
  esac
fi

# Ménage : images du projet qu'aucun conteneur n'utilise plus (anciens builds), images sans nom,
# cache de build de plus d'une semaine.
sudo docker image prune -af --filter label=com.docker.compose.project=apps > /dev/null
sudo docker image prune -f > /dev/null
sudo docker builder prune -f --filter until=168h > /dev/null

sudo docker compose ps --format 'table {{.Name}}\t{{.Status}}'
echo -e "${GREEN}✓ Déployé.${NC}"
