# Installation Guide — MARATHON-2026

## 1. Requirements

- WordPress 6.4+, PHP 8.0+ (8.2+ recommended), MySQL 5.7+/MariaDB 10.4+
  - PHP extensions: `mbstring`, `zip` (for the Bengali DOCX form), `gd` (media), `curl`
- Node.js 20+ and npm for the Next.js frontend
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
   // Shared secret for the Next.js admin token layer.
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

## 3. Next.js frontend

1. From the repository root:

   ```bash
   npm install
   cp .env.example .env.local
   ```

2. Fill `.env.local`:

   ```
   NEXT_PUBLIC_WORDPRESS_URL=https://cms.example.com
   NEXT_PUBLIC_WORDPRESS_API_URL=https://cms.example.com/wp-json/bmw-marathon/v1
   NEXT_PUBLIC_SITE_URL=https://marathon.example.com
   WORDPRESS_AUTH_CLIENT_ID=bmw-marathon-frontend
   WORDPRESS_AUTH_CLIENT_SECRET=<same long random string as BMW_AUTH_SECRET>
   ```

   Only `NEXT_PUBLIC_*` variables reach the browser. Authentication secrets are
   used server-side only.

3. Run:

   ```bash
   npm run dev      # development
   npm run build    # production build
   npm start
   ```

## 4. CORS

Public REST calls from the browser need CORS. In
**BMW Marathon → Plugin Settings → Allowed Origins**, add one origin per line:

```
https://marathon.example.com
```

Admin API calls are proxied through the Next.js server
(`/api/admin/...`), so the session token never reaches the browser.

## 5. Roles & login

- Admin login page: `/admin/login` on the Next.js site (authenticates against
  WordPress; httpOnly cookie session).
- wp-admin remains available at `https://cms.example.com/wp-admin` with the
  full BMW Marathon menu.

## 6. Email notifications

Configure SMTP under **BMW Marathon → Email Settings**. On each registration
the plugin emails the participant (receipt link) and the admin.

## 7. Verifying the installation

- `GET https://cms.example.com/wp-json/bmw-marathon/v1/event` returns the event JSON.
- Submit a test registration at `/registration`; you should receive a
  `BMWM26-00001`-style registration ID and a downloadable PDF receipt.
- Open `/verify/BMWM26-00001` and scan the receipt QR — both must resolve.
- Log into `/admin/login` and confirm the dashboard statistics load.
