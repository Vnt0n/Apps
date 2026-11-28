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

### 1. Nouveau dépôt GitHub (Mac)

Le dépôt **vnton.xyz** garde son webhook Hostinger, qui déploie vnton.xyz à chaque push. Ce dossier ne doit donc **plus jamais** pousser vers lui : son contenu remplacerait vnton.xyz.

1. Une fois la session Claude de ce dossier terminée, renomme le dossier :

   ```bash
   mv ~/Documents/Code/vnton.xyz ~/Documents/Code/Apps
   ```

2. Sur GitHub, crée un dépôt **privé** `Apps`, vide (sans README ni licence).
3. ⚠️ **Avant tout push**, fais pointer le dossier vers ce nouveau dépôt :

   ```bash
   cd ~/Documents/Code/Apps && git remote set-url origin git@github.com:<TON_PSEUDO>/Apps.git && git remote -v
   ```

   Les deux lignes affichées doivent finir par `Apps.git`.

4. Simule l'ajout pour contrôler ce qui partira (aucun `.env`, aucun `.DS_Store`) :

   ```bash
   git add --all --dry-run
   ```

5. Envoie le code :

   ```bash
   git add --all && git commit -m "apps.vnton.xyz : site statique servi par Caddy sur le VPS"
   ```

   ```bash
   git push -u origin main
   ```

### 2. DNS

L'enregistrement `apps` pointe déjà vers le VPS (vérifié le 28/11/2026 : c'est Caddy qui répond). Rien à faire.

### 3. Clé de déploiement (VPS)

Elle permet au VPS de **lire** ce seul dépôt.

```bash
# VPS
ssh-keygen -t ed25519 -N "" -C "deploy-apps" -f ~/.ssh/github_apps
printf 'Host github-apps\n  HostName github.com\n  User git\n  IdentityFile ~/.ssh/github_apps\n  IdentitiesOnly yes\n' >> ~/.ssh/config
chmod 600 ~/.ssh/config
cat ~/.ssh/github_apps.pub
```

Sur GitHub → dépôt **Apps** → **Settings** → **Deploy keys** → **Add deploy key** : colle la ligne affichée, **sans** cocher « Allow write access ».

```bash
# VPS
ssh -T github-apps
```

Résultat attendu : `Hi <TON_PSEUDO>/Apps! You've successfully authenticated…`

### 4. Cloner et lancer (VPS)

```bash
# VPS
cd ~ && git clone github-apps:<TON_PSEUDO>/Apps.git
~/Apps/deploy.sh
```

Le script construit l'image, démarre le conteneur, copie le bloc Caddy dans `/etc/caddy/` (mot de passe `sudo` demandé), puis termine par un avertissement jaune « Site pas encore publié » suivi d'une commande : elle sert à l'étape 5.

### 5. Publier le site dans Caddy (VPS, une seule fois)

> ⚠️ **Après** le premier `deploy.sh`, qui a copié `/etc/caddy/apps.caddy` : un Caddyfile qui importe un fichier absent empêcherait Caddy de redémarrer au prochain reboot, et tous tes sites tomberaient.

```bash
# VPS
sudo cp /etc/caddy/Caddyfile /etc/caddy/Caddyfile.avant-apps
printf '\nimport apps.caddy %s\n' vnton.xyz | sudo tee -a /etc/caddy/Caddyfile && sudo systemctl reload caddy
~/Apps/deploy.sh
```

Résultat attendu : `🌍 https://apps.vnton.xyz répond.`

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

### 7. vnton.xyz : fermer l'ancien formulaire

Tant que le dépôt **vnton.xyz** n'a pas changé, vnton.xyz sert l'ancien site, **avec l'ancien formulaire PHP** (`/apps/send_email.php`). Il a une faille : le champ « nom » permet d'ajouter des destinataires cachés et donc d'envoyer du spam depuis l'hébergement Hostinger. Dès qu'apps.vnton.xyz est en ligne, remplace le contenu du dépôt vnton.xyz par les seules redirections, dans un clone séparé :

```bash
cd ~/Documents/Code && git clone git@github.com:<TON_PSEUDO>/vnton.xyz.git vnton.xyz && cd vnton.xyz
```

```bash
git rm -rq . && cp ~/Documents/Code/Apps/deploy/vnton.xyz.htaccess .htaccess && git add .htaccess && git commit -m "Le site des apps vit sur apps.vnton.xyz : redirections" && git push
```

Le webhook déploie aussitôt. `test-manager/`, qui n'est pas dans le dépôt, reste en place. Vérifie :

```bash
curl -sI https://vnton.xyz/apps/piksy/privacy.html | grep -iE '^(HTTP|location)'
```

Résultat attendu : `HTTP/2 301` vers `https://apps.vnton.xyz/piksy/privacy.html`.

Le jour du mini-site, garde ces redirections dans son `.htaccess` : les liens donnés à l'App Store en dépendent.

### 8. App Store Connect

Remplace les adresses de support et de politique de confidentialité de chaque app par les nouvelles (`https://apps.vnton.xyz/piksy/privacy.html`…). Rien d'urgent : les anciennes redirigent.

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
| Le conteneur redémarre en boucle | erreur dans `deploy/site/Caddyfile` | `cd ~/Apps && docker compose logs site --tail 30` |
| `deploy.sh` affiche un code `000` | certificat pas encore obtenu | `sudo journalctl -u caddy -n 50 --no-pager` |
| Erreur 502 | conteneur arrêté | `docker compose ps`, puis `~/Apps/deploy.sh` |
| `git pull` refuse (« not possible to fast-forward ») | fichier du dépôt modifié sur le VPS | `git status` ; ne jamais modifier sur le VPS un fichier du dépôt |
