# API Reference — `bmw-marathon/v1`

Base URL: `{wordpressUrl}/wp-json/bmw-marathon/v1` (see `src/environments/environment.prod.ts`)

All endpoints validate and sanitize input, escape output, return proper HTTP
status codes and use `WP_Error` bodies (`{ code, message, data.status }`).

## Authentication

`POST /auth/login` — `{ username, password }` →
`{ token, expires_in, user: { id, name, email, roles, capabilities } }`

The token is an HMAC-SHA256-signed payload (secret: `BMW_AUTH_SECRET` or the
WordPress auth salt). Send it as `Authorization: Bearer <token>`. Failed
logins are throttled per username+IP (8 / 15 min).

## Public endpoints

| Method | Path | Description |
| --- | --- | --- |
| GET | `/event` | Event record (dates, times, venue, fee, status) |
| GET | `/event/settings` | Branding, contact, registration config (public subset) |
| GET | `/route` | Ordered route locations with coordinates |
| GET | `/categories` | Active race categories |
| GET | `/gallery?per_page=60` | Gallery images (URLs + dimensions) |
| POST | `/registration` | Create registration (multipart: `data` JSON + files) |
| GET | `/registration/verify/{registration_id}` | Public verification (no private fields) |
| GET | `/registration/receipt/{registration_id}?format=pdf\|html` | Receipt PDF / print view |
| GET | `/registration/download-form?format=docx\|html` | Bengali registration form |

### `POST /registration`

Multipart form:

- `data` — JSON string:
  - online: `full_name, bib_name, date_of_birth, gender, blood_group,
    government_id_number, mobile_number, email, emergency_*,
    residential_address, medical_conditions, allergy, asthma,
    regular_medication, race_category_id, t_shirt_size, estimated_finish_time,
    previous_timing_link, running_club, declaration_accepted, signature,
    minor { guardian_name, guardian_relationship, guardian_mobile,
    guardian_id_number, guardian_signature, guardian_presence }`
  - offline (`method: "offline"`): `full_name, mobile_number, race_category_id`
- files: `photo` (required online), `age_proof` + `guardian_id`
  (required under 18), `scanned_form` (required offline)

Accepted file types: PDF/JPG/JPEG/PNG; photo+docs ≤ 5 MB, scanned form ≤ 10 MB.
Rate limited per IP (default 10/hour), honeypot field `website` is rejected.

Response `201`:

```json
{
  "registration_id": "BMWM26-00001",
  "participant_id": 12,
  "receipt_url": "https://cms.example.com/wp-json/bmw-marathon/v1/registration/receipt/BMWM26-00001",
  "verify_url": "https://cms.example.com/wp-json/bmw-marathon/v1/registration/verify/BMWM26-00001"
}
```

## Admin endpoints (Bearer token + `bmw_*` capability)

| Method | Path | Capability |
| --- | --- | --- |
| GET | `/admin/dashboard` | `bmw_manage_reports` |
| GET | `/admin/participants?search&status&payment_status&race_category&page&per_page` | `bmw_manage_participants` |
| GET | `/admin/participants/{id}` | `bmw_manage_participants` |
| PATCH | `/admin/participants/{id}` | `bmw_manage_participants` |
| PATCH | `/admin/participants/{id}/status` (`pending\|approved\|rejected`) | `bmw_manage_participants` |
| GET | `/admin/documents?document_type&search` | `bmw_manage_documents` |
| GET | `/admin/documents/{id}` | `bmw_manage_documents` (streams the file) |
| GET | `/admin/receipts` | `bmw_manage_participants` |
| GET | `/admin/receipts/{id}?format=pdf\|html` | `bmw_manage_participants` |
| GET | `/admin/reports` | `bmw_manage_reports` |
| GET / PATCH | `/admin/settings` | `bmw_manage_settings` |
| POST | `/admin/gallery` (multipart `image`, `title`, `category`, `sort_order`) | `bmw_manage_settings` |
| DELETE | `/admin/gallery/{id}` | `bmw_manage_settings` |
| POST | `/admin/bib/assign` (`participant_id`, optional `bib_number`) | `bmw_manage_participants` |
| GET | `/admin/export?format=csv\|excel\|json&status&payment_status&race_category&search` | `bmw_manage_reports` |

Notes:

- Approving a participant without a BIB auto-assigns the next atomic BIB
  number (`BMW-1001`, …) from the event counter.
- Document and receipt downloads are audit-logged.
- Settings PATCH ignores the `email` and `security` groups (managed from
  wp-admin only).

## Capabilities

`bmw_manage_event`, `bmw_manage_participants`, `bmw_manage_documents`,
`bmw_manage_payments`, `bmw_manage_reports`, `bmw_manage_settings`

Roles:

- **Marathon Super Admin** — everything
- **Marathon Event Manager** — event, participants, documents, payments, reports
- **Marathon Registration Operator** — participants + documents (no settings, reports, payments)
