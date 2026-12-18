# MARATHON-2026 — Headless WordPress + Next.js

**BANKURA MORNING WALKERS GROUP**

Run for Fitness. Run for Unity. Run for Bankura.

A complete, production-ready marathon event management system:

- **WordPress backend** — single source of truth: event data, registrations, participants, BIBs, receipts, documents, payments, reports, gallery and settings.
- **Next.js 16 frontend** — premium public website, animated route map, multi-step registration, admin dashboard.

```
├── src/                     # Next.js App Router frontend
│   ├── app/                 # Public pages + /admin dashboard + /api proxy
│   ├── components/          # ui / layout / landing / registration / route-map / admin
│   ├── lib/wordpress/       # WP REST client, auth, endpoints
│   └── types/
├── wordpress/
│   └── wp-content/
│       ├── themes/bmw-marathon-headless/        # Headless theme
│       └── plugins/bmw-marathon-event-manager/  # Core plugin (business logic + REST API)
├── docs/
│   ├── INSTALLATION.md
│   ├── DEPLOYMENT.md
│   └── API.md
└── .env.example
```

## Feature overview

| Area | Highlights |
| --- | --- |
| Public website | Cinematic hero, countdown, Bengali about section, highlights, category cards, masonry gallery with lightbox — all content from WordPress |
| Route map | React Leaflet + OpenStreetMap, animated runner, directional arrows, road geometry via OSRM, route timeline, provisional-route badge |
| Registration | Online multi-step form (RHF + Zod, signature pad, photo/minor-doc uploads) and offline flow (Bengali DOCX/print form → scan upload) |
| IDs & BIBs | Atomic, concurrency-safe counters (`BMWM26-00001`, `BMW-1001`), admin manual/automatic assignment |
| Documents | Private storage outside the public uploads URL, `.htaccess`-denied, capability-checked streaming, audit-logged access |
| Receipts | Server-generated A4 PDF with QR verification code + Unicode print view, public verify page |
| Admin | Next.js dashboard (charts, filters, drawers) and full wp-admin suite (16 screens) |
| Security | HMAC session tokens, custom roles/capabilities, rate limiting, honeypot, sanitized REST API, audit logs |

## Quick start

See [docs/INSTALLATION.md](docs/INSTALLATION.md).

```bash
# Frontend
cp .env.example .env.local    # point at your WordPress install
npm install
npm run dev
```

WordPress: install `wordpress/wp-content` into a WordPress site, activate the
**BMW Marathon Headless** theme and the **BMW Marathon Event Manager** plugin
(tables, roles, event and route seed on activation).

## Documentation

- [Installation guide](docs/INSTALLATION.md)
- [Deployment guide](docs/DEPLOYMENT.md)
- [API reference](docs/API.md)
