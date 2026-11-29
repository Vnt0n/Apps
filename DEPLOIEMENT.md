# Déploiement d'Apps

Guide pas à pas pour mettre en ligne et maintenir **https://apps.vnton.xyz** sur le VPS Hostinger, comme Outils et les jeux.
Tu exécutes toutes les commandes toi-même : celles marquées **Mac** dans le dossier du projet sur ton Mac, celles marquées **VPS** dans une session SSH, avec ton utilisateur habituel (jamais en root).

## Vue d'ensemble

```
Navigateur ──HTTPS──▶ Caddy (installé sur le VPS, certificat Let's Encrypt)
                        │  apps.vnton.xyz      GET et HEAD seulement
                        └─▶ conteneur Caddy  127.0.0.1:8860   lit les fichiers de site/, rien d'autre
```

- **`site/`** : le site tel qu'il est servi, **100 % statique** : HTML, CSS, images et deux petits scripts exécutés dans le navigateur. Aucun code ne s'exécute sur le serveur : ni PHP, ni formulaire, ni base de données. Le contact passe par un lien `mailto:`.
- **Le conteneur** : Caddy seul, dans une image *distroless* (ni shell, ni gestionnaire de paquets), utilisateur non-root, système de fichiers en lecture seule, aucun privilège Linux, aucun secret. Ses règles d'URL (pages sans `.html`, anciennes adresses `/apps/…`) sont dans `deploy/site/Caddyfile`.
- **Caddy du VPS** : déjà en place pour tes autres sites. Il reçoit un bloc de plus, `apps.caddy`, qui refuse toute requête autre que GET et HEAD.
- **Ni indexation ni IA**, comme les jeux et le blog : `site/robots.txt` interdit tout, l'en-tête `X-Robots-Tag` accompagne chaque réponse, chaque page porte une balise `robots`, et les robots d'IA connus reçoivent un 403 (sauf sur `robots.txt`). Les liens donnés à l'App Store restent accessibles : ne pas être indexé n'empêche personne d'ouvrir une page.

Aucun fichier propre au serveur, sauf les copies du bloc Caddy faites par `deploy.sh` : `/etc/caddy/apps.caddy` et `/etc/caddy/apps.caddy.prev` (version précédente, remise si Caddy refuse la nouvelle).

Fil'o (`site/filo/`) est ignoré par git tant qu'elle n'est pas publiée : il n'arrive donc pas sur le VPS. Le jour de sa sortie, retire `filo/` du `.gitignore` et décommente son bloc dans `site/index.html`.

## Premier déploiement

Fait le 29/11/2026. Ces étapes restent ici pour référence, en cas de réinstallation du VPS.

### 1. Dépôt GitHub (Mac)

Le code vit dans le dépôt **privé** `Vnt0n/Apps`, dossier `~/Documents/Code/Apps` sur le Mac (`git remote -v` doit finir par `Apps.git`).

Le dépôt **vnton.xyz** garde son webhook Hostinger, qui déploie vnton.xyz à chaque push. Ce dossier ne doit donc **jamais** pousser vers lui : son contenu remplacerait vnton.xyz.

### 2. DNS

L'enregistrement `apps` pointe vers le VPS. Rien à faire.

### 3. Clé de déploiement (VPS)

Elle permet au VPS de **lire** ce seul dépôt.

```bash
# VPS
ssh-keygen -t ed25519 -N "" -C "deploy-apps" -f ~/.ssh/github_apps
printf '\nHost github-apps\n  HostName github.com\n  User git\n  IdentityFile ~/.ssh/github_apps\n  IdentitiesOnly yes\n' >> ~/.ssh/config
chmod 600 ~/.ssh/config
cat ~/.ssh/github_apps.pub
```

Sur GitHub → dépôt **Apps** → **Settings** → **Deploy keys** → **Add deploy key** : colle la ligne affichée, **sans** cocher « Allow write access ». Cette clé permet seulement au VPS de lire ce dépôt : GitHub ne déploie rien et ne contacte jamais le VPS. Une clé par dépôt (GitHub refuse de réutiliser celle d'Outils).

```bash
# VPS
ssh -T github-apps
```

Résultat attendu : `Hi Vnt0n/Apps! You've successfully authenticated…`

### 4. Cloner et lancer (VPS)

```bash
# VPS
cd ~ && git clone github-apps:Vnt0n/Apps.git
~/Apps/deploy.sh
```

Le script construit l'image, démarre le conteneur, copie le bloc Caddy dans `/etc/caddy/` (mot de passe `sudo` demandé), puis termine par un avertissement jaune « Site pas encore publié » suivi d'une commande : elle sert à l'étape 5.

### 5. Publier le site dans Caddy (VPS, une seule fois)

> ⚠️ **Après** le premier `deploy.sh`, qui a copié `/etc/caddy/apps.caddy` : un Caddyfile qui importe un fichier absent empêcherait Caddy de redémarrer au prochain reboot, et tous tes sites tomberaient.

Si Caddy refuse la nouvelle config, la commande remet aussitôt le Caddyfile d'origine (sinon il resterait en place, et le prochain reboot ferait tomber tous tes sites) :

```bash
# VPS
[ -f /etc/caddy/apps.caddy ] && sudo cp /etc/caddy/Caddyfile /etc/caddy/Caddyfile.avant-apps && printf '\nimport apps.caddy %s\n' vnton.xyz | sudo tee -a /etc/caddy/Caddyfile && { sudo systemctl reload caddy && echo "✅ Caddy rechargé" || { sudo cp /etc/caddy/Caddyfile.avant-apps /etc/caddy/Caddyfile && echo "❌ Refusé : Caddyfile remis comme avant"; }; }
```

```bash
# VPS
~/Apps/deploy.sh
```

Résultat attendu : `✅ Caddy rechargé`, puis `🌍 https://apps.vnton.xyz répond.`

### 6. Vérifications (Mac)

Une ancienne adresse donnée à l'App Store mène à la nouvelle :

```bash
curl -sI https://apps.vnton.xyz/apps/piksy/privacy.html | grep -iE '^(HTTP|location)'
```

Résultat attendu : `HTTP/2 301` et `location: /piksy/privacy.html`.

Toute écriture est refusée :

```bash
curl -s -o /dev/null -w '%{http_code}\n' -X POST https://apps.vnton.xyz/
```

Résultat attendu : `405`.

Aucun moteur de recherche ni robot d'IA n'est le bienvenu :

```bash
curl -sI https://apps.vnton.xyz/ | grep -i '^x-robots-tag'
```

```bash
curl -s -o /dev/null -w '%{http_code}\n' -A 'GPTBot' https://apps.vnton.xyz/
```

Résultats attendus : `x-robots-tag: noindex, nofollow…`, puis `403`.

### 7. vnton.xyz : les redirections (Mac)

vnton.xyz reste sur l'**hébergement web Hostinger** (pas le VPS), déployé par webhook à chaque push vers le dépôt `Vnt0n/vnton.xyz`. Depuis le 29/11/2026, ce dépôt ne contient plus que `.htaccess`, copie de `deploy/vnton.xyz.htaccess` :

- fichiers cachés (dont le `.git` que le déploiement Hostinger laisse dans `public_html`) : 404 ;
- `/apps/…`, `/donate`, `/filo` : 301 vers apps.vnton.xyz ;
- `/` : 302 vers apps.vnton.xyz, en attendant le mini-site.

L'ancien formulaire PHP, qui permettait d'envoyer du spam depuis l'hébergement, n'existe plus.

Pour changer ces redirections, modifie `deploy/vnton.xyz.htaccess` ici, puis recopie-le dans le clone séparé `~/Documents/Code/vnton.xyz` (jamais depuis ce dossier, voir l'étape 1) :

```bash
cd ~/Documents/Code/vnton.xyz && [ "$(git remote get-url origin)" = "https://github.com/Vnt0n/vnton.xyz.git" ] && git pull --ff-only && cp ~/Documents/Code/Apps/deploy/vnton.xyz.htaccess .htaccess && git status --short
```

Puis `git commit -am "…" && git push` : le webhook déploie aussitôt. Vérifie :

```bash
curl -sI https://vnton.xyz/apps/piksy/privacy.html | grep -iE '^(HTTP|location)'
```

Résultat attendu : `HTTP/2 301` vers `https://apps.vnton.xyz/piksy/privacy.html`.

Le jour du mini-site, garde ces redirections et la règle des fichiers cachés dans son `.htaccess` : les liens donnés à l'App Store en dépendent.

### 8. App Store Connect

| App | URL de support | URL de la politique de confidentialité |
|---|---|---|
| Piksy | `https://apps.vnton.xyz/piksy/` | `https://apps.vnton.xyz/piksy/privacy.html` |
| Simple Dart Club | `https://apps.vnton.xyz/simple-dart-club/` | `https://apps.vnton.xyz/simple-dart-club/privacy.html` |
| Simple Sleep Control | `https://apps.vnton.xyz/simple-sleep-control/` | `https://apps.vnton.xyz/simple-sleep-control/privacy.html` |
| Simple Tomato | `https://apps.vnton.xyz/#contact` | `https://apps.vnton.xyz/simple-tomato/privacy.html` |

Simple Tomato : remplace l'URL de support par `https://apps.vnton.xyz/simple-tomato/` quand sa page (vide pour l'instant) aura un contenu et un contact. L'URL de confidentialité se règle dans **App Privacy**, celle de support sur la page de la version (par langue). Rien d'urgent : les anciennes adresses `vnton.xyz/apps/…` redirigent.

## Mettre à jour

1. **Mac** : `deploy/test/site-local.sh` si tu as touché à `Dockerfile`, `compose.yml` ou `deploy/site/Caddyfile`, puis `git push`.
2. **VPS** : `~/Apps/deploy.sh`.

Le script affiche les commits reçus (un commit que tu ne reconnais pas doit t'alerter), se relance s'il a lui-même changé, reconstruit l'image, ne recrée le conteneur que s'il a changé, recopie le bloc Caddy seulement s'il a changé (l'ancien est remis si Caddy le refuse) et fait le ménage Docker.

## Mises à jour de sécurité

Le seul logiciel exposé est **Caddy**, deux fois : celui du VPS (à jour avec tes autres sites, voir le guide d'Outils) et celui du conteneur. Pour celui du conteneur, abonne-toi au flux https://github.com/caddyserver/caddy/releases.atom ; à chaque version corrective (Mac) :

1. relève l'empreinte : `docker buildx imagetools inspect caddy:<version>-alpine`, ligne `Digest:` ;
2. remplace version et empreinte dans la première ligne `FROM` du `Dockerfile` ;
3. `deploy/test/site-local.sh`, puis `git push`, puis `~/Apps/deploy.sh` sur le VPS.

L'image d'exécution (`distroless/static`) est la même qu'Outils : rafraîchis les deux en même temps.

## Tester sur le Mac

Docker Desktop lancé, dans le dossier du projet. Le script vérifie pages, redirections, 404, refus des écritures et verrouillage du conteneur (lecture seule, non-root, sans shell ni privilège), en une minute environ :

```bash
deploy/test/site-local.sh
```

Pour simplement parcourir le site sur http://localhost:8860 :

```bash
docker compose up --build
```

## Dépannage

| Symptôme | Cause probable | Que faire |
|---|---|---|
| `deploy.sh` s'arrête sur un message ❌ rouge | lancement avec `sudo`, dossier qui n'est pas un clone | suivre le message ; lancer le script avec ton utilisateur |
| Le conteneur redémarre en boucle | erreur dans `deploy/site/Caddyfile` | `cd ~/Apps && sudo docker compose logs site --tail 30` |
| `deploy.sh` affiche un code `000` | certificat pas encore obtenu | `sudo journalctl -u caddy -n 50 --no-pager` |
| Erreur 502 | conteneur arrêté | `cd ~/Apps && sudo docker compose ps`, puis `~/Apps/deploy.sh` |
| `git pull` refuse (« not possible to fast-forward ») | fichier du dépôt modifié sur le VPS | `git status` ; ne jamais modifier sur le VPS un fichier du dépôt |
