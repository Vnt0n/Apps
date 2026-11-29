# PROJECT-CONTEXT

LLM-only. Present state. Telegraphic. ⚠️ = pitfall (rule → reason). Update after every significant change; no history, no todo.

## Purpose / constraints

- Showcase + privacy policies of the owner's free iOS/macOS apps (Simple Dart Club, Simple Sleep Control, Piksy; Simple Tomato and Fil'o unreleased). Site text English; repo docs French. Privacy/support URLs are given in App Store Connect.
- Live at `https://apps.vnton.xyz` since 2026-11-29, Hostinger VPS (same as Outils, Jeux, blog), Let's Encrypt cert via host Caddy. Human guide `DEPLOIEMENT.md` (French): first deployment (reference for a VPS rebuild), updates, security updates.
- App Store Connect URLs: support = `https://apps.vnton.xyz/<app>/` (contact mailto in footer), privacy = `https://apps.vnton.xyz/<app>/privacy.html`. Simple Tomato: support = `https://apps.vnton.xyz/#contact` while `site/simple-tomato/index.html` is an empty placeholder (no contact → App Review). Old `https://vnton.xyz/apps/…` URLs may still be in ASC: they 301 here.
- Priorities: security > lightness > features. **100 % static, no server-side code, ever** (owner's hardened VPS: adding attack surface is refused). The PHP contact form was removed (Reply-To header injection = spam relay); contact = `mailto:contact@vnton.xyz` button. No third-party script (reCAPTCHA gone, matches "no tracking").
- Not crawled, not indexed, no AI (same policy as Jeux and blog).

## Workflow rules (owner's)

- Owner runs ssh, deployment, builds, tests, Docker, commits and pushes; assistant gives commands one at a time and waits for the output. Assistant may run read-only `curl` checks against the live sites.
- Mac: Docker only. Local check before a push touching `Dockerfile`, `compose.yml`, `deploy/site/Caddyfile` or `site/robots.txt`: `deploy/test/site-local.sh` (owner runs it).
- Repo: GitHub `Vnt0n/Apps` (private), branch `main`, Mac folder `~/Documents/Code/Apps` (remote over HTTPS). ⚠️ Never push this folder to the GitHub repo `vnton.xyz` → its 2 Hostinger webhooks deploy every push onto vnton.xyz (Hostinger web hosting, not the VPS); this layout would replace that site.
- Deploy model: no webhook, no CI. Owner pushes, then on VPS (user `vnt0n`) runs `~/Apps/deploy.sh` (git pull --ff-only as the user, `sudo docker compose` build, `compose up --wait`, copies `deploy/caddy/apps.caddy` to `/etc/caddy/` with sudo + rollback if Caddy refuses, checks `https://apps.<domain>/` = 200, prunes). Clone via `~/.ssh/config` alias `github-apps` (read-only deploy key `~/.ssh/github_apps`, one key per repo: GitHub refuses reuse). `/etc/caddy/Caddyfile` ends with `import apps.caddy vnton.xyz` (after `import outils.caddy vnton.xyz`); pre-import backup `/etc/caddy/Caddyfile.avant-apps`. Domain constant `DOMAIN=vnton.xyz` in deploy.sh; no `.env`, no secret, no server-only file.
- ⚠️ `vnt0n` is NOT in group `docker` (owner's hardening, 2026-11-29: that group = root without password) → every `docker` call on the VPS needs `sudo`, in deploy.sh too; never `sudo ./deploy.sh` → git would run as root (root-owned files, later pulls fail). Same rule for Outils, Jeux, blog scripts.

## Architecture

- Host Caddy (VPS, systemd) `apps.{args[0]}` block, imported as `import apps.caddy vnton.xyz`: encode, HSTS (no includeSubDomains), nosniff, Referrer-Policy, non-GET/HEAD → 405, `reverse_proxy 127.0.0.1:8860`.
- 1 container `site` (compose project `apps`): Caddy 2.11.9 binary on `gcr.io/distroless/static-debian13:nonroot` (same digest as Outils), uid 65532, read-only rootfs, `cap_drop: ALL`, no-new-privileges, tmpfs `/tmp` only (XDG dirs), 128m, pids 32, `127.0.0.1:8860:8080`. No HEALTHCHECK (no shell/curl in image).
- `deploy/site/Caddyfile` (container): `admin off`, `persist_config off`, `auto_https off`; `X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai` on every response; AI bots by User-Agent → 403 except `/robots.txt`; `/apps` and `/apps/*` → 301 to root path (old URLs given to App Store); `try_files {path} {path}.html` (extensionless pages); dotfiles → 404; `file_server` (no browse: dir without index → 404; dir without slash → 308).
- Robots, 4 layers: `site/robots.txt` (Disallow all + AI list), header above, `<meta name="robots">` in every page `<head>`, UA block. ⚠️ AI list identical in `site/robots.txt`, `deploy/site/Caddyfile` and Jeux (`Proxy/default.conf.template`, `Accueil_front/public/robots.txt`) → keep in phase.
- Old domain `vnton.xyz`: Hostinger web hosting, deployed by webhook from GitHub repo `Vnt0n/vnton.xyz` (Mac clone `~/Documents/Code/vnton.xyz`, separate from Apps). Since 2026-11-29 that repo holds only `.htaccess` = copy of `deploy/vnton.xyz.htaccess`: dotfiles → 404, 301 `/apps/…`, `/donate`, `/filo` → apps.vnton.xyz, `/` → 302. Old PHP form gone; nothing else on that hosting. To change: edit `deploy/vnton.xyz.htaccess` here, copy it into that clone, owner commits/pushes there. Future mini-site there must keep these redirects (App Store links).
- ⚠️ Keep the dotfile rule in `deploy/vnton.xyz.htaccess` → Hostinger's git deploy leaves `.git` in `public_html` (Hostinger answers 403 today; the rule is the second layer).

## Layout

- `site/`: served files. `index.html` (lineup, support/tips, about, contact mailto), `<app>/index.html` + `<app>/privacy.html`, `donate/` (redirect to PayPal), `css/site.css` (cache-bust `?v=6` on pages using it), `javascript/support-bar.js`, `carousel.js`, `images/`, `robots.txt`, `favicon.svg`.
- `site/filo/`: gitignored until Fil'o ships (also commented out in `index.html` lineup and footer) → absent on VPS.
- `Dockerfile`: stage `build` (caddy alpine, digest pinned) → `cp /usr/bin/caddy /caddy`, copy `site/`, normalize perms; runtime distroless.
- `.dockerignore`: whitelist (`site/`, `deploy/site/Caddyfile`), no dotfiles.
- `deploy/test/site-local.sh`: builds + runs on Mac, checks pages, redirects, 404/405, robots layers, container lockdown (read-only, CapDrop ALL, NNP, uid 65532, no shell), no form/third-party script.

## Pitfalls

- ⚠️ `cp` the caddy binary (never use `/usr/bin/caddy` as is) → official binary has file capability `cap_net_bind_service`; exec fails under `cap_drop: ALL` + no-new-privileges.
- ⚠️ Keep the `chmod` normalization in Dockerfile → several dirs/files are 700/600 on the owner's Mac; COPY keeps modes → 403 for uid 65532.
- ⚠️ tmpfs must be owned by the container uid (`uid=65532,gid=65532`) → Docker tmpfs root is root-owned.
- ⚠️ Caddy redirects are relative (`Location: /piksy/`) → no http/https rewrite needed behind host Caddy; keep it that way (no absolute self-URLs).
- Spam: `contact@vnton.xyz` is published in clear on every page (as before) → harvesters can collect it; filtering happens at the mailbox. The site itself can no longer send mail.
- Mail of `vnton.xyz` = Proton custom domain since 2026-11-29 (addresses `contact@`, `jeux@`, `blog@`; no catch-all). DNS zone stays in Hostinger hPanel (NS `dns-parking.com`): MX/SPF/DKIM/DMARC = Proton only (`p=quarantine`). Jeux and blog send via `smtp.protonmail.ch:465` implicit TLS, one SMTP token per app (send-only, revocable). ⚠️ Never re-add Hostinger DKIM/SPF records → DKIM alone passes DMARC: anyone holding the old Hostinger mailbox password could send as vnton.xyz.
- Caddy updates: container Caddy pinned by digest; bump on each Caddy security release (feed `https://github.com/caddyserver/caddy/releases.atom`), same distroless digest as Outils (refresh both together).
