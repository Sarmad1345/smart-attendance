# How to put new changes live

- Live site: https://mild-red-mosquito-75.hostingersite.com
- Server folder: `~/domains/mild-red-mosquito-75.hostingersite.com/app`
- The server gets the code from the `main` branch on GitHub.
- The server has no Node, so CSS/JS is built on your computer and uploaded.

Run the commands one at a time. If one fails, stop there.

---

## One-time setup: enable SSH

1. hPanel → your website → **Advanced → SSH Access** → **Enable**.
2. Set the SSH password there (it is not the database password).
3. After 5 minutes, test it in PowerShell:

```bash
ssh -p 65002 u531037113@145.79.30.89
```

Nothing appears on screen while you type the password; that is normal. Type `exit` to leave.

---

## Part 1: Push the code to GitHub (on your computer)

Open PowerShell and go into WSL:

```bash
wsl -d Ubuntu
```

```bash
cd ~/projects/smart-attendance-workspace/smart-attendance
```

See what changed:

```bash
git status
```

Add your files by name (leave out anything changed by mistake):

```bash
git add path/to/file1 path/to/file2
```

```bash
git commit -m "describe what changed"
```

```bash
git push -u origin HEAD
```

If you are on a branch other than `main`, open a Pull Request on GitHub and **merge** it.
The server only takes `main`.

---

## Part 2: Build CSS/JS (on your computer)

After merging, get the latest `main`:

```bash
git checkout main
```

```bash
git pull origin main
```

Only if `package.json` changed:

```bash
npm ci
```

Only if `composer.json` changed:

```bash
composer install
```

Build (pass the app name, otherwise the browser tab says "Laravel"):

```bash
VITE_APP_NAME="Smart Attendance" npm run build
```

---

## Part 3: Upload the build (on your computer)

```bash
scp -P 65002 -r public/build u531037113@145.79.30.89:domains/mild-red-mosquito-75.hostingersite.com/app/public/
```

---

## Part 4: Update the server

```bash
ssh -p 65002 u531037113@145.79.30.89
```

```bash
cd ~/domains/mild-red-mosquito-75.hostingersite.com/app
```

Select the right PHP version (once per login):

```bash
PHP=/opt/alt/php84/usr/bin/php
```

Back up the database, when there is a new migration (it asks for the database password):

```bash
mysqldump -u u531037113_attend -p --no-tablespaces u531037113_attendance > ../backup-$(date +%F-%H%M).sql
```

Get the new code:

```bash
git pull origin main
```

Packages (only if `composer.json` / `composer.lock` changed):

```bash
$PHP /usr/local/bin/composer2 install --no-dev --optimize-autoloader --no-scripts
```

```bash
$PHP artisan package:discover
```

Update the database tables:

```bash
$PHP artisan migrate --force
```

Refresh the caches (always run these, otherwise new routes and config are not picked up):

```bash
$PHP artisan optimize:clear
```

```bash
$PHP artisan config:cache
```

```bash
$PHP artisan view:cache
```

```bash
exit
```

---

## Part 5: Check

1. Open the site and press `Ctrl + F5`.
2. Log in and look at your change.
3. Check-ins appear under Admin → **Logs**.

---

## What to run when

| What changed | Parts |
|---|---|
| PHP only (controller, route, model) | 1, 4, 5 |
| Vue / CSS / JS | 1, 2, 3, 4, 5 |
| New migration | 1, 4 (with backup), 5 |
| `.env` setting | `nano .env` on the server, then the cache commands |

If you added a new page or route, run Parts 2 and 3 as well.

---

## If something fails

Look at the server log:

```bash
tail -n 50 storage/logs/laravel.log
```

| Problem | Fix |
|---|---|
| SSH says "Connection closed" | SSH is not enabled in hPanel |
| `git pull` mentions "local changes" | Check `git status`; do not edit code on the server |
| Blank page or old design | Repeat Parts 2 and 3, then `Ctrl + F5` |
| "Vite manifest" error | The build was not uploaded (Part 3) |
| `proc_open` error | You forgot `--no-scripts` on the composer command |
| 500 error | Read the log, then run `$PHP artisan optimize:clear` |

**Never run:** `migrate:fresh`, `migrate:refresh`, `db:wipe` (they erase all data) or `db:seed` (it creates test accounts).
