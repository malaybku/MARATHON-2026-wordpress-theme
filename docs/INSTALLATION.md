# Installation Guide — MARATHON-2026

## 1. Requirements

- WordPress 6.4+, PHP 8.0+ (8.2+ recommended), MySQL 5.7+/MariaDB 10.4+
  - PHP extensions: `mbstring`, `zip` (for the Bengali DOCX form), `gd` (media), `curl`
- Node.js 20+ and npm for the Angular frontend
- HTTPS in production (required for secure cookies)

## 2. WordPress backend

1. Install WordPress normally on e.g. `https://cms.example.com`.
2. Copy `wordpress/wp-content/` from this repository into your WordPress root
   (it contains the theme and the plugin).
3. Activate the **BMW Marathon Headless** theme (Appearance → Themes).
4. Activate the **BMW Marathon Event Manager** plugin (Plugins).
   Activation creates:
   - custom tables (`wp_bmw_events`, `wp_bmw_participants`, `wp_bmw_documents`,
     `wp_bmw_routes`, `wp_bmw_payments`, `wp_bmw_counters`, `wp_bmw_receipts`,
     `wp_bmw_gallery`, `wp_bmw_audit_logs`)
   - the roles *Marathon Super Admin*, *Marathon Event Manager*,
     *Marathon Registration Operator* and the `bmw_*` capabilities
   - the default event, the 11-point provisional route and the race categories
5. Give your WordPress accounts one of the marathon roles
   (Users → Profile), or use an administrator.
6. Configure **BMW Marathon → Event Settings** (dates, fees, branding, contact)
   and **BMW Marathon → Marathon Route** (verify/adjust coordinates).
7. Optional but recommended — in `wp-config.php`:

   ```php
   // Shared secret for the admin API token layer (used by wp-admin endpoints and any custom admin clients).
   define( 'BMW_AUTH_SECRET', 'a-long-random-string-shared-with-the-frontend' );
   ```

   If not defined, the plugin falls back to WordPress auth salts.
8. Upload the official logo under **BMW Marathon → Event Settings → Logo URL**
   (paste the media library URL of the uploaded logo).
9. Bengali registration form: the plugin generates the DOCX/print form itself.
   To use the official DOCX/PDF instead, upload it to the media library and set
   its attachment ID under **BMW Marathon → Event Settings → official_form_attachment_id**.

### Private document storage

Uploaded participant files are stored in `wp-content/uploads/bmw-private/`
with an `.htaccess` denying direct web access. For extra isolation on nginx
or shared hosting, protect that directory at the server level too (deny all).

## 3. Angular frontend

1. From the repository root:

   ```bash
   npm install
   ```

2. Point the frontend at WordPress:

   - `src/environments/environment.ts` — development defaults
   - `src/environments/environment.prod.ts` — used by `npm run build`

   ```ts
   export const environment = {
     production: true,
     wordpressUrl: 'https://cms.example.com',
     wordpressApiUrl: '', // defaults to {wordpressUrl}/wp-json/bmw-marathon/v1
   };
   ```

   Set `wordpressApiUrl` only if the REST namespace lives on a different base
   than `{wordpressUrl}/wp-json/bmw-marathon/v1`. If both values are empty, the
   app calls `/wp-json/bmw-marathon/v1` on its own origin (use when WordPress
   and the frontend are proxied behind the same domain).

3. Run:

   ```bash
   npm start         # development server (http://localhost:4200)
   npm run build     # production build in dist/marathon-frontend
   ```

## 4. CORS

Public REST calls from the browser need CORS. In
**BMW Marathon → Plugin Settings → Allowed Origins**, add one origin per line:

```
https://marathon.example.com
```

Site administration happens in WordPress itself — no admin traffic flows
through the Angular app.

## 5. Roles & login

- Site administration: `https://cms.example.com/wp-admin` with the full
  **BMW Marathon** menu. Assign users the *Marathon Super Admin*,
  *Marathon Event Manager* or *Marathon Registration Operator* roles.

## 6. Email notifications

Configure SMTP under **BMW Marathon → Email Settings**. On each registration
the plugin emails the participant (receipt link) and the admin.

## 7. Verifying the installation

- `GET https://cms.example.com/wp-json/bmw-marathon/v1/event` returns the event JSON.
- Submit a test registration at `/registration`; you should receive a
  `BMWM26-00001`-style registration ID and a downloadable PDF receipt.
- Open `/verify/BMWM26-00001` and scan the receipt QR — both must resolve.
- Log into wp-admin as a marathon-role user and confirm the BMW Marathon dashboard statistics load.
