# Deploying GlamifyMe (make it live)

GitHub Pages **cannot** run PHP or MySQL, so the website needs a host that runs Docker/PHP plus a MySQL database.
A free combination that works well for portfolio projects:

- **Web app:** [Render](https://render.com) (Docker web service, free plan)
- **Database:** any MySQL-compatible cloud database with a free tier, e.g. [Aiven for MySQL](https://aiven.io)
  or [TiDB Cloud](https://tidbcloud.com)

> Free-plan limits and sign-up rules change often - check each provider's current pricing page before you start.
> On Render's free plan the app "sleeps" after inactivity, so the first visit after a break can take ~30-60 seconds.
> Mention this in your README/interviews; it is normal for free hosting.

## Step 1 - Push the code to GitHub
```bash
git init
git add .
git status          # make sure .env is NOT listed
git commit -m "Initial commit: GlamifyMe booking system"
git branch -M main
git remote add origin https://github.com/YOUR_GITHUB_USERNAME/glamifyme.git
git push -u origin main
```

## Step 2 - Create the free MySQL database
1. Create a MySQL service on your chosen provider (free plan, region close to you / India if available).
2. Copy the connection details: **host, port, database name, user, password**.
3. Cloud databases require an encrypted connection, so you will set `DB_SSL=true` (see Step 3).
   - TiDB Cloud and most providers with a public certificate: `DB_SSL=true` is enough.
   - Aiven: either download their `ca.pem` and set `DB_SSL_CA` to its path, or (simpler for a demo) also set
     `DB_SSL_VERIFY=false` - the traffic is still encrypted, but the server certificate is not verified.
4. If the provider created an empty database with a different name, use that name in `DB_NAME`.

## Step 3 - Create the web service on Render
1. Render dashboard -> **New** -> **Web Service** -> connect your GitHub repo `glamifyme`.
2. **Runtime:** Docker (Render detects the `Dockerfile`). **Instance type:** Free.
3. Add these **Environment Variables**:

| Key | Value |
|---|---|
| `DB_HOST` | host from Step 2 |
| `DB_PORT` | port from Step 2 (often `3306`, `4000` for TiDB, or a custom port) |
| `DB_NAME` / `DB_USER` / `DB_PASS` | from Step 2 |
| `DB_SSL` | `true` |
| `ADMIN_USERNAME` | e.g. `admin` |
| `ADMIN_PASSWORD` | a strong password with letters and numbers (8+ characters) |
| `APP_DEBUG` | `false` |
| `APP_TIMEZONE` | `Asia/Kolkata` |

4. Click **Create Web Service**. On every start the container runs `scripts/init_db.php`, which creates the tables,
   loads the sample salons and creates the admin account (only if none exists), then starts Apache.
5. When the deploy finishes, open the `https://<your-app>.onrender.com` URL. Log in to
   `/admin/login.php` with the admin credentials you set.
6. After the first successful start you may **delete the `ADMIN_PASSWORD` variable** from Render - the account already
   exists in the database.

## Step 4 - Optional SMS (Twilio)
Add `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN` and `TWILIO_FROM_NUMBER` as environment variables.
Trial Twilio accounts can only text numbers you have verified in the Twilio console. Without these variables the
app simply skips SMS.

## Step 5 - Show it off
- Put the live URL at the top of `README.md` and in the GitHub repo's **About -> Website** field.
- Add screenshots to `docs/screenshots/`.
- Add the repo to your resume and LinkedIn "Projects".

## Troubleshooting
| Symptom | Likely cause / fix |
|---|---|
| "Something went wrong" page | Check Render **Logs**. Usually wrong `DB_*` values or `DB_SSL` not set to `true`. |
| Log shows `SQLSTATE[HY000] [2002]` | Wrong host/port, or the database blocks outside connections (enable public access / allow-list). |
| Log shows certificate / SSL errors | Set `DB_SSL_VERIFY=false` (Aiven) or provide the provider's CA via `DB_SSL_CA`. |
| Admin login fails | The admin is created only if none exists. Check the logs for "Created admin account". |
| Site is slow on first visit | Free instance was asleep; it wakes up after a short delay. |

## Alternative: traditional PHP hosting (cPanel / InfinityFree)
Upload the contents of `public/` to the host's web root (`htdocs`) and the `src/`, `database/` and `scripts/` folders
**one level above** the web root if the host allows it (otherwise keep them beside `public` and set the web root to
`public`). Create a MySQL database in the control panel, import `database/schema.sql` and `database/seed.sql` with
phpMyAdmin, create a `.env` file with your DB details, and insert your admin account by running
`scripts/init_db.php` (or generate a hash with `password_hash()` and insert it into the `admins` table).
