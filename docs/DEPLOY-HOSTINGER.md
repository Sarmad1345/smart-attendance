# Deploy to Hostinger (shared / hPanel) — temporary domain

Goal: get Smart Attendance live on your Hostinger **temporary** domain
(`https://xxxx.hostingersite.com`) for testing. Moving to the real domain later =
change `APP_URL` only.

Requirements on the server: PHP **8.2+** (set it in hPanel), MySQL, HTTPS.

---

## Step 0 — Build locally (already done here)

Shared hosting has no Node, so assets are built on your machine and uploaded.

```bash
npm run build          # creates public/build  (done)
```

`.env.hostinger` (in the project root) is your production env template, with an
APP_KEY already generated. You will rename it to `.env` on the server and fill the
DB values.

---

## Step 1 — Create the database (hPanel)

1. hPanel → **Databases → MySQL Databases**.
2. Create a database, a user, and a strong password. Hostinger prefixes them
   (e.g. `u123456789_attend`).
3. Note the **DB name, user, password**. Host stays `localhost`.

---

## Step 2 — Upload the project

Pick ONE method.

### A) SSH (if your plan has it — easiest)
```bash
# on the server, in your home dir
git clone <your-repo-url> smart-attendance      # or upload a zip and unzip
cd smart-attendance
composer install --no-dev --optimize-autoloader
# public/build is already in the repo/zip from Step 0
```

### B) File Manager (no SSH)
1. On your machine, zip the project **including** `vendor/` and `public/build/`,
   but **excluding** `node_modules/`, `.git/`, `tests/`.
2. hPanel → **Files → File Manager** → upload the zip into your hosting area
   (e.g. `~/domains/<domain>/` or `~/`), then **Extract**.

> If you cannot run `composer install` on the server (no SSH), the zip **must**
> contain `vendor/`. Build the zip from this project after `composer install`.

---

## Step 3 — Point the domain to `public/`

Laravel must be served from its `public/` folder.

- **Preferred:** hPanel → your domain → set **Document Root** to
  `.../smart-attendance/public`.
- **If you cannot change the document root:** put the Laravel app one level above
  `public_html`, and copy the contents of `public/` into `public_html`, then edit
  `public_html/index.php` so the two `require` paths point to the app folder
  (`__DIR__.'/../smart-attendance/vendor/autoload.php'` and `.../bootstrap/app.php`).

---

## Step 4 — Configure `.env`

1. Rename `.env.hostinger` → `.env` (File Manager or `mv`).
2. Fill:
   - `APP_URL=https://xxxx.hostingersite.com` (your temp domain, https, no slash)
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` from Step 1
3. `APP_KEY` is already set. If you want a fresh one and have SSH:
   `php artisan key:generate`.

---

## Step 5 — Create the tables

### With SSH / hPanel Terminal
```bash
php artisan migrate --force
php artisan config:cache
php artisan admin:create          # make your real admin login
```

### Without SSH (phpMyAdmin import)
Ask me to generate a `smart-attendance.sql` dump; then:
1. hPanel → **Databases → phpMyAdmin** → select your DB → **Import** → upload the
   `.sql` file.
2. Create the admin: easiest is to add one SSH/terminal run of `admin:create`
   later, or I can include an admin row in the dump.

> Do **not** run `db:seed` in production (it creates the test admin/employee and a
> test Wi-Fi). Delete those if you ever seed by mistake.

---

## Step 6 — HTTPS

hPanel → **Security → SSL** → install the free SSL for the temp domain. Wait until
it is active, then confirm `https://xxxx.hostingersite.com` loads with a padlock.
The device token travels on every request, so HTTPS is required.

---

## Step 7 — First check

1. Open `https://xxxx.hostingersite.com` → login page (Smart Attendance).
2. Log in as the admin you created.
3. Admin → **Office Wi-Fi**: add your office router(s) SSID + BSSID (one row per
   BSSID / band). Add the **public IP** too; turn on `ATTENDANCE_CHECK_PUBLIC_IP`
   in `.env` for real production.
4. Admin → **Employees**: add employees. **Devices**: register each laptop.
5. Install the agent on a laptop (current method: copy `agent/windows`, run
   `install.ps1` with the server URL + token). The one-line installer is a separate
   feature (see `docs/one-line-install-spec.md`).
6. Admin → **Logs**: watch check-in attempts come in.

---

## Settings for shared hosting (already in `.env.hostinger`)

- `APP_ENV=production`, `APP_DEBUG=false`
- `QUEUE_CONNECTION=sync` — no background worker needed
- `SESSION_DRIVER=file`, `CACHE_STORE=file` — no extra services
- `MAIL_MAILER=log` — password-reset emails go to `storage/logs/laravel.log`
  (switch to SMTP when you want real emails)

## Permissions

`storage/` and `bootstrap/cache/` must be writable by the web server
(File Manager → set to 755/775 if you hit a 500 error).

## Moving to the real domain later

1. Point the real domain's document root to the same `public/`.
2. Change `APP_URL` in `.env` to the real https URL.
3. `php artisan config:clear` (or clear cached config).
4. Re-install the agent on laptops that were enrolled against the temp domain.
