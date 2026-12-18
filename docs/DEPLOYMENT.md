# Deployment Guide — MARATHON-2026

## Architecture

```
Visitor ──► Next.js (frontend + server proxy)  ──► WordPress REST API ──► MySQL
                        │
                        └── httpOnly cookie session; admin token never client-side
```

## 1. WordPress hosting

1. Provision PHP 8.1+/MySQL 8 hosting with HTTPS (Let's Encrypt).
2. Deploy WordPress; copy `wordpress/wp-content/` into the site root.
3. Activate theme + plugin (see Installation guide).
4. **Server hardening**
   - Deny web access to `wp-content/uploads/bmw-private/` at the server level:
     - Apache: the plugin writes `.htaccess` (`Require all denied`) automatically.
     - nginx:
       ```nginx
       location ^~ /wp-content/uploads/bmw-private/ { deny all; return 403; }
       ```
   - Set `define('BMW_AUTH_SECRET', '…')` in `wp-config.php`.
   - Keep `WP_DEBUG` off; enable `DISALLOW_FILE_EDIT`.
   - Restrict `/wp-login.php` rate limits; the REST login endpoint is throttled
     per username+IP (8 attempts / 15 min) by the plugin.
5. Backups: nightly database dump + `bmw-private` directory
   (`wp db export` + rsync), e.g. via cron.
6. WordPress object cache (Redis) recommended; public REST reads are
   cache-friendly (they are revalidated by the frontend with 60–300 s TTLs).

## 2. Next.js hosting

Any Node host (Vercel, Railway, Fly.io, a VPS behind nginx).

```bash
npm ci
npm run build
npm start        # PORT=3000
```

Environment (production):

```
NEXT_PUBLIC_WORDPRESS_URL=https://cms.example.com
NEXT_PUBLIC_WORDPRESS_API_URL=https://cms.example.com/wp-json/bmw-marathon/v1
NEXT_PUBLIC_SITE_URL=https://marathon.example.com
WORDPRESS_AUTH_CLIENT_ID=bmw-marathon-frontend
WORDPRESS_AUTH_CLIENT_SECRET=<BMW_AUTH_SECRET value>
```

Node server notes:

- Set `NODE_ENV=production` (cookies get `Secure` automatically).
- Behind a proxy, forward `X-Forwarded-Proto` so `https` is detected.

## 3. Route map & OSRM

The route page fetches road-following geometry from the public OSRM demo
server (`router.project-osrm.org`). For production reliability, self-host
OSRM with the West Bengal extract and point the frontend at it by changing the
fetch URL in `src/components/route-map/route-view.tsx`. Until a verified
route is confirmed, the UI shows the **provisional route** badge (toggle it
off in Event Settings once coordinates are verified).

## 4. CI checks

```bash
npm run lint
npm run build
find wordpress -name "*.php" -exec php -l {} \;
```

## 5. Pre-launch checklist

- [ ] Event date/times/fees set in wp-admin (nothing is hardcoded in the frontend)
- [ ] Route coordinates verified (provisional flag off) and distance updated
- [ ] Logo + hero banner configured
- [ ] Race categories, fees and age limits reviewed
- [ ] Registration window (open/close) set
- [ ] SMTP configured; test mail received
- [ ] HTTPS enforced on both domains; CORS allow-list contains the frontend origin
- [ ] `bmw-private` directory unreachable over HTTP
- [ ] Test registration → receipt → QR verify → admin approve → BIB assignment
- [ ] Backup cron in place (database + private documents)
