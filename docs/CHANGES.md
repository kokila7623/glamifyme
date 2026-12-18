# What changed from the original project

The original project (HTML + PHP + MySQL, built in XAMPP) worked as a college demo. This version keeps the same idea,
pages and look, but fixes security problems and organises the code the way professional PHP projects are structured.

## 1. Security fixes

| Original problem | Fix |
|---|---|
| Twilio Account SID and Auth Token hard-coded in `sms.php` / `twiliosend.php` | Removed. Credentials come from environment variables; SMS is optional. **Rotate the old token in Twilio.** |
| Passwords stored as plain text; admin "Users" page displayed them | `password_hash()` (bcrypt) + `password_verify()`; hashes are never displayed |
| Admin panel reachable by anyone who typed `/admin_panel/` | Every admin page requires an admin session; admin and customer sessions are separate |
| SQL injection in `reg.php`, `app.php`, delete controller | PDO prepared statements everywhere |
| User login did not create a session | Session login with `session_regenerate_id()`, `HttpOnly`/`SameSite`/`Secure` cookies |
| No CSRF protection | CSRF token on every form, verified on every POST |
| Output not escaped (XSS) | All output escaped with `htmlspecialchars`; strict Content-Security-Policy (no inline scripts) |
| DB credentials (`root`, empty password) copied into ~10 files | One `Database` class configured from environment variables |
| No brute-force protection | 5 failed logins per 15 minutes locks that account/IP combination |
| Admin could upload anything / unvalidated input | Image chosen from a whitelist; server-side validation of every field |

## 2. Functional improvements

- Real salon database table with address, phone and image (previously images stored as BLOBs / hard-coded arrays)
- Proper relational schema with foreign keys: `users`, `admins`, `salons`, `services`, `appointments`
- Booking is linked to the logged-in user and to a service; validation for name, phone, date (not in the past, max 90 days
  ahead) and time slots
- **Double-booking prevention** (transaction + row lock) and live availability API
- "My bookings" page with cancel; admin can confirm/cancel; status badges
- Admin dashboard with statistics and charts; add/edit/delete salons (delete used to be the only action)
- Live salon search and JSON API
- Optional Twilio SMS confirmation (booking received / confirmed)
- Accessible, responsive layout (mobile menu, skip link, labels, reduced-motion support)

## 3. Code quality and DevOps

- Clear folder structure (`public/`, `src/`, `database/`, `scripts/`, `tests/`, `docs/`); only `public/` is web-exposed
- `schema.sql` / `seed.sql` and an idempotent `init_db.php` instead of a manual phpMyAdmin setup
- 37 unit tests and 53 end-to-end HTTP checks (`tests/`), run automatically by GitHub Actions
- Dockerfile + Docker Compose for one-command setup; deployment guide
- README with setup, configuration, ER diagram, API docs; MIT license; `.gitignore`; `.env.example`
- Postman collection with automated tests for the JSON API

## 4. Files and size

Removed from the upload: WordPress (2 copies), XAMPP dashboard, Twilio SDK source, `vendor/`, old drafts
(`glamify project/`, `uploads/`), duplicate pages, unused e-commerce template files and WhatsApp images.
The 10.7 MB hero video was re-encoded to 1.9 MB, and all images were resized and converted to WebP.
**Result: 153 MB (11,162 files) -> about 2.7 MB (71 files).**

## 5. Things to be honest about in interviews

- The admin template was adapted from an e-commerce dashboard; the booking logic, database design, security layer,
  API, tests and Docker setup are yours to explain.
- Two-factor authentication, payments, reviews and e-mail reminders are *not* implemented (they are in the roadmap).
  Do not claim them on your resume.
- Salon photos are stock images; the salon names/areas come from your original data (addresses and phones other than
  Naturals Salon are generic placeholders - update them in the admin panel).
- Two of the ten salons from your original database were not visible in your report screenshots, so the seed data has
  eight. Add the rest from the admin panel.
