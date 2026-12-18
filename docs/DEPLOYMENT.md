# Deployment Guide — MARATHON-2026

## Architecture

```
Visitor ──► Angular static app (CDN / static host)  ──► WordPress REST API ──► MySQL
                                                            │
                                                            └── wp-admin: full site administration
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

## 2. Angular frontend hosting

The Angular build output is fully static — host `dist/marathon-frontend/browser`
on any static host or CDN (Netlify, Vercel, Cloudflare Pages, GitHub Pages, or
nginx/Apache on a VPS).

```bash
npm ci
npm run build       # output: dist/marathon-frontend/browser
```

Set the WordPress location in `src/environments/environment.prod.ts` before
building:

```ts
export const environment = {
  production: true,
  wordpressUrl: 'https://cms.example.com',
  wordpressApiUrl: '',
};
```

Static hosting notes:

- **SPA fallback is required** so deep links like `/registration` or
  `/verify/BMWM26-00001` resolve to `index.html`:
  - nginx: `location / { try_files $uri $uri/ /index.html; }`
  - Apache: enable `mod_rewrite` with a fallback rule to `index.html`
  - Netlify/Vercel/Cloudflare Pages: set the SPA rewrite
    (`/* → /index.html`, status 200)
- Serve over HTTPS; the browser calls WordPress directly, so the WordPress
  CORS allow-list must contain the frontend origin.
- Optional: proxy `/wp-json` to WordPress on the same origin and leave
  `wordpressUrl` empty to avoid CORS entirely.

## 3. Route map & OSRM

The route page fetches road-following geometry from the public OSRM demo
server (`router.project-osrm.org`). For production reliability, self-host
OSRM with the West Bengal extract and point the frontend at it by changing the
fetch URL in `src/app/pages/route-page/route-page.ts`. Until a verified
route is confirmed, the UI shows the **provisional route** badge (toggle it
off in Event Settings once coordinates are verified).

## 4. CI checks

```bash
npx ng build
find wordpress -name "*.php" -exec php -l {} \;
```

## 5. Pre-launch checklist

- [ ] Event date/times/fees set in wp-admin (nothing is hardcoded in the frontend)
- [ ] Route coordinates verified (provisional flag off) and distance updated
- [ ] Logo + hero banner configured
- [ ] Race categories, fees and age limits reviewed
- [ ] Registration window (open/close) set
- [ ] SMTP configured; test mail received
- [ ] HTTPS enforced; CORS allow-list contains the frontend origin (or /wp-json proxied same-origin)
- [ ] `bmw-private` directory unreachable over HTTP
- [ ] Test registration → receipt → QR verify → admin approve → BIB assignment
- [ ] Backup cron in place (database + private documents)
