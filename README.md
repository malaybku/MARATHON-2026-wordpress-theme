# MARATHON-2026 — Headless WordPress + Angular

**BANKURA MORNING WALKERS GROUP**

Run for Fitness. Run for Unity. Run for Bankura.

A complete, production-ready marathon event management system:

- **WordPress backend** — single source of truth: event data, registrations, participants, BIBs, receipts, documents, payments, reports, gallery and settings.
- **Angular 22 public frontend** — premium public website, animated route map, multi-step registration. Site administration happens in the full WordPress admin suite.

```
├── src/                     # Angular 22 standalone app (public site)
│   ├── app/
│   │   ├── core/            # WordPress REST client, models, SEO service, icon registry
│   │   ├── layout/          # Navbar, footer
│   │   ├── pages/           # home, about, route, registration, gallery, contact, verify
│   │   └── shared/          # gallery masonry + lightbox, reveal-on-scroll directive
│   └── environments/        # WordPress URL configuration (dev/prod)
├── wordpress/
│   └── wp-content/
│       ├── themes/bmw-marathon-headless/        # Headless theme
│       └── plugins/bmw-marathon-event-manager/  # Core plugin (business logic + REST API + admin UI)
├── docs/
│   ├── INSTALLATION.md
│   ├── DEPLOYMENT.md
│   └── API.md
└── angular.json
```

## Feature overview

| Area | Highlights |
| --- | --- |
| Public website | Cinematic hero with parallax + animated runners, countdown, Bengali about section, highlights, category cards, masonry gallery with lightbox — all content from WordPress |
| Route map | Leaflet + OpenStreetMap, animated runner, directional arrows, road geometry via OSRM, route timeline, provisional-route badge |
| Registration | Online multi-step form (Reactive Forms, signature pad, photo/minor-doc uploads) and offline flow (Bengali DOCX/print form → scan upload) |
| IDs & BIBs | Atomic, concurrency-safe counters (`BMWM26-00001`, `BMW-1001`), admin manual/automatic assignment |
| Documents | Private storage outside the public uploads URL, `.htaccess`-denied, capability-checked streaming, audit-logged access |
| Receipts | Server-generated A4 PDF with QR verification code + Unicode print view, public verify page |
| Admin | Full wp-admin suite (16 BMW Marathon screens: dashboard, participants, documents, payments, reports, gallery, settings, …) |
| Security | HMAC session tokens for admin APIs, custom roles/capabilities, rate limiting, honeypot, sanitized REST API, audit logs |

## Quick start

See [docs/INSTALLATION.md](docs/INSTALLATION.md).

```bash
# Frontend
npm install
npm start          # dev server on http://localhost:4200
npm run build      # production build in dist/marathon-frontend
```

Configure the WordPress location in `src/environments/environment.ts`
(development) and `src/environments/environment.prod.ts` (production build).

WordPress: install `wordpress/wp-content` into a WordPress site, activate the
**BMW Marathon Headless** theme and the **BMW Marathon Event Manager** plugin
(tables, roles, event and route seed on activation). Site administration
happens at `https://cms.example.com/wp-admin` under the **BMW Marathon** menu.

## Documentation

- [Installation guide](docs/INSTALLATION.md)
- [Deployment guide](docs/DEPLOYMENT.md)
- [API documentation](docs/API.md)
