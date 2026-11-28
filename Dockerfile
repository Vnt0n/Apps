# syntax=docker/dockerfile:1
# apps.vnton.xyz : site 100 % statique, servi par Caddy. Aucun code exécuté côté serveur (ni PHP, ni CGI).
# Images de base figées par empreinte (index multi-arch). Rafraîchir : docker buildx imagetools inspect <image:tag>

# 1. Préparation : binaire de Caddy et fichiers du site.
FROM caddy:2.11.9-alpine@sha256:003a97808e781aa9f7e75cc2f43d34d461099031faf5e20faefb9f61126836f0 AS build
# cp ne recopie pas les attributs étendus : le binaire perd sa capacité « ouvrir les ports < 1024 », inutile
# sur le port 8080 et qui l'empêcherait de démarrer avec cap_drop ALL.
RUN cp /usr/bin/caddy /caddy
COPY site/ /srv/
# Droits remis à plat, quels que soient ceux du dossier copié (sur le Mac, certains sont en 700) :
# tout appartient à root, lisible par tous, modifiable par personne d'autre.
RUN find /srv -type d -exec chmod 755 {} + \
 && find /srv -type f -exec chmod 644 {} +

# 2. Exécution : ni shell, ni gestionnaire de paquets, utilisateur non-root (même base qu'Outils).
FROM gcr.io/distroless/static-debian13:nonroot@sha256:25ac8f0c3b2334a9eb05452266bd4697864a8c8ef0ef71e5e6480d7f92868329
COPY --from=build /caddy /caddy
COPY --from=build /srv/ /srv/
COPY deploy/site/Caddyfile /etc/caddy/Caddyfile
# Seuls fichiers écrits par Caddy (identifiant d'instance) : dans /tmp, monté en mémoire par compose.yml.
ENV XDG_CONFIG_HOME=/tmp/config XDG_DATA_HOME=/tmp/data
USER 65532:65532
EXPOSE 8080
ENTRYPOINT ["/caddy", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
