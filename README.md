# GlamifyMe - Salon Appointment Booking System

[![CI](https://github.com/YOUR_GITHUB_USERNAME/glamifyme/actions/workflows/ci.yml/badge.svg)](https://github.com/YOUR_GITHUB_USERNAME/glamifyme/actions)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479a1)
![License](https://img.shields.io/badge/license-MIT-green)

GlamifyMe lets customers find local beauty salons in Bengaluru, check which time slots are free and book an
appointment online. Salon administrators manage salons, customers and appointments from a dashboard.

**Live demo:** _add your link here after deploying (see [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md))_

> Built as my BCA final-year project and later rebuilt with secure authentication, a cleaner architecture,
> automated tests and Docker support.

## Screenshots

_Add screenshots of the home page, salon search, booking form and admin dashboard to `docs/screenshots/`
and show them here:_

```md
![Home](docs/screenshots/home.png)
```

## Features

**Customers**
- Sign up / log in (passwords hashed with bcrypt, session protected)
- Search salons by name or area, with live results (JSON API + vanilla JavaScript)
- Book a service with date, time, and party size; taken slots are disabled automatically
- Double-booking is prevented with a database transaction and row lock
- "My bookings" page with cancel option
- Optional SMS confirmation through Twilio

**Administrators**
- Separate admin login protected by sessions on every admin page
- Dashboard with totals and booking charts
- Add, edit and delete salons; view customers; confirm or cancel appointments

**Engineering**
- PDO with prepared statements everywhere, CSRF tokens on every form, output escaping, strict Content-Security-Policy
- Login rate limiting (5 failed attempts per 15 minutes), open-redirect protection, safe image selection
- Unit tests, 50+ end-to-end HTTP checks, GitHub Actions CI, Docker and Docker Compose
- All secrets come from environment variables (`.env`), never from code

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8 (no framework), PDO |
| Database | MySQL / MariaDB |
| Frontend | HTML5, CSS3 (responsive, no framework), vanilla JavaScript |
| Integrations | Twilio SMS (REST API, optional) |
| DevOps | Docker, Docker Compose, GitHub Actions |
| Tools | Git, GitHub, Postman, phpMyAdmin |

## Quick start

### Option A - Docker (easiest)
```bash
git clone https://github.com/YOUR_GITHUB_USERNAME/glamifyme.git
cd glamifyme
docker compose up --build
```
Open <http://localhost:8080>. Admin panel: <http://localhost:8080/admin/login.php>
(user `admin`, password `Admin12345` - **local demo only**; set `ADMIN_PASSWORD` to change it).

### Option B - XAMPP / WAMP
1. Install XAMPP (PHP 8.0 or newer) and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\glamifyme`.
3. In phpMyAdmin create a database named `glamifydb`.
4. Copy `.env.example` to `.env` and set:
   ```
   APP_BASE_PATH=/glamifyme/public
   ADMIN_USERNAME=admin
   ADMIN_PASSWORD=choose-a-strong-password1
   ```
5. From the project folder run `php scripts/init_db.php` (creates tables, sample salons and your admin account).
6. Visit <http://localhost/glamifyme/public/>.

### Option C - PHP built-in server
```bash
cp .env.example .env          # edit DB_* and ADMIN_* values
php scripts/init_db.php
php -S localhost:8000 -t public
```

## Configuration

All settings are environment variables (or lines in `.env`):

| Variable | Purpose | Default |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection | `127.0.0.1`, `3306`, `glamifydb`, `root`, empty |
| `DB_SSL` | `true` for cloud databases that require TLS | `false` |
| `ADMIN_USERNAME`, `ADMIN_PASSWORD` | First admin, created by `init_db.php` | - |
| `APP_BASE_PATH` | Sub-folder when not served from the web root | empty |
| `APP_DEBUG` | Show errors on screen (development only) | `false` |
| `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER` | Enable SMS | disabled |

## Project structure

```
glamifyme/
├── public/            web root (only this folder is exposed by the server)
│   ├── index.php, salons.php, salon.php, book.php, login.php, register.php, my-appointments.php ...
│   ├── admin/         admin dashboard, users, salons, appointments
│   ├── api/           JSON endpoints (salons, availability)
│   └── assets/        css, js, optimised images, hero video
├── src/               application code (config, auth, validation, booking logic, views)
├── database/          schema.sql, seed.sql
├── scripts/           init_db.php (tables + starter data + admin)
├── tests/             run.php (unit tests), smoke.sh (end-to-end tests)
├── docs/              deployment guide, change log, Postman collection
├── Dockerfile, docker-compose.yml, .github/workflows/ci.yml
└── .env.example
```

## Database design

```mermaid
erDiagram
    USERS ||--o{ APPOINTMENTS : books
    SALONS ||--o{ APPOINTMENTS : receives
    SERVICES ||--o{ APPOINTMENTS : "is for"
    USERS { int id PK
            string username UK
            string email UK
            string password_hash }
    ADMINS { int id PK
             string username UK
             string password_hash }
    SALONS { int id PK
             string name UK
             string location
             string address
             string phone
             string image }
    SERVICES { int id PK
               string name UK }
    APPOINTMENTS { int id PK
                   int user_id FK
                   int salon_id FK
                   int service_id FK
                   string customer_name
                   string phone
                   date appt_date
                   time appt_time
                   int people
                   enum status }
    LOGIN_ATTEMPTS { int id PK
                     string identifier
                     string ip
                     timestamp attempted_at }
```

## JSON API

| Endpoint | Description |
|---|---|
| `GET /api/salons.php?q=jaya` | Salons whose name or area match `q` (optional) |
| `GET /api/availability.php?salon_id=1&date=2026-12-31` | Free and booked time slots for a salon on a date |

Import [`docs/postman_collection.json`](docs/postman_collection.json) into Postman to try them
(includes automated response tests).

## Testing

```bash
php tests/run.php                                  # unit tests (no database needed)
php -S 127.0.0.1:8099 -t public &                  # then, with the database initialised:
BASE=http://127.0.0.1:8099 ADMIN_USER=admin ADMIN_PASS=your-admin-password bash tests/smoke.sh
```
The smoke test registers users, books, double-books, cancels, logs into the admin area and checks security
behaviour (CSRF, SQL injection attempts, access control, rate limiting). CI runs the same checks on every push.

## Security notes

- Passwords: `password_hash()` / `password_verify()`; admin and customer accounts are separate.
- SQL: prepared statements only. Output: escaped with `htmlspecialchars`. Forms: CSRF tokens.
- Sessions: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, regenerated on login.
- Headers: Content-Security-Policy, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`.
- Only `public/` is web-accessible; configuration and source live outside it.
- Always use a strong admin password and HTTPS in production.

## Roadmap

- Two-factor authentication for admins
- Salon reviews and ratings
- Email reminders and calendar (Google/Outlook) sync
- Per-salon opening hours and staff scheduling
- Online payments

## License

[MIT](LICENSE) - Kokila S K
