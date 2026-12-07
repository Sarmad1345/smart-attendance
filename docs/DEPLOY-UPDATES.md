# Naye changes live karne ka tareeqa

- Live site: https://mild-red-mosquito-75.hostingersite.com
- Server folder: `~/domains/mild-red-mosquito-75.hostingersite.com/app`
- Code GitHub ki `main` branch se server par aata hai.
- Server par Node nahi hai, isliye CSS/JS aapke computer par build hoke upload hoti hai.

Har command ek ek karke chalayein. Kisi command mein error aaye to aage na barhein.

---

## Ek baar ka setup: SSH on karein

1. hPanel → apni website → **Advanced → SSH Access** → **Enable**.
2. Wahi SSH password set karein (database password alag hota hai).
3. 5 minute baad PowerShell mein test karein:

```bash
ssh -p 65002 u531037113@145.79.30.89
```

Password likhte waqt screen par kuch nazar nahi aata, ye normal hai. Bahar aane ke liye `exit`.

---

## Hissa 1: Code GitHub par bhejein (aapke computer par)

PowerShell khol kar WSL mein jayein:

```bash
wsl -d Ubuntu
```

```bash
cd ~/projects/smart-attendance
```

Dekhein kya badla hai:

```bash
git status
```

Apni files add karein (file ke naam likhein, jo galti se badli ho wo na dalein):

```bash
git add path/to/file1 path/to/file2
```

```bash
git commit -m "yahan likhein kya badla"
```

```bash
git push -u origin HEAD
```

Agar aap `main` ke ilawa kisi branch par hain, to GitHub par Pull Request bana kar **merge** karein.
Server sirf `main` leta hai.

---

## Hissa 2: CSS/JS build karein (aapke computer par)

Merge ke baad `main` ka taza code lein:

```bash
git checkout main
```

```bash
git pull origin main
```

Sirf tab chalayein jab `package.json` badla ho:

```bash
npm ci
```

Sirf tab chalayein jab `composer.json` badla ho:

```bash
composer install
```

Build (app ka naam saath dena zaroori hai, warna tab par "Laravel" aata hai):

```bash
VITE_APP_NAME="Smart Attendance" npm run build
```

---

## Hissa 3: Build upload karein (aapke computer par)

```bash
scp -P 65002 -r public/build u531037113@145.79.30.89:domains/mild-red-mosquito-75.hostingersite.com/app/public/
```

---

## Hissa 4: Server update karein

```bash
ssh -p 65002 u531037113@145.79.30.89
```

```bash
cd ~/domains/mild-red-mosquito-75.hostingersite.com/app
```

PHP ka sahi version (har naye login par ek baar):

```bash
PHP=/opt/alt/php84/usr/bin/php
```

Database ka backup, sirf jab naya migration ho (DB password poochega):

```bash
mysqldump -u u531037113_attend -p --no-tablespaces u531037113_attendance > ../backup-$(date +%F-%H%M).sql
```

Naya code lein:

```bash
git pull origin main
```

Packages (sirf jab `composer.json` / `composer.lock` badla ho):

```bash
$PHP /usr/local/bin/composer2 install --no-dev --optimize-autoloader --no-scripts
```

```bash
$PHP artisan package:discover
```

Database tables update:

```bash
$PHP artisan migrate --force
```

Cache taza karein (ye hamesha chalayein, warna naye routes/config nahi dikhte):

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

## Hissa 5: Check karein

1. Site kholein aur `Ctrl + F5` dabayein.
2. Login karein aur apna naya change dekhein.
3. Admin → **Logs** mein check-in aa rahe hain.

---

## Kab kya chalana hai

| Kya badla | Hisse |
|---|---|
| Sirf PHP (controller, route, model) | 1, 4, 5 |
| Vue / CSS / JS | 1, 2, 3, 4, 5 |
| Naya migration | 1, 4 (backup ke saath), 5 |
| `.env` setting | Server par `nano .env`, phir cache wali commands |

Naya page ya route banaya ho to Hissa 2 aur 3 bhi chalayein.

---

## Error aaye to

Server ka log dekhein:

```bash
tail -n 50 storage/logs/laravel.log
```

| Masla | Hal |
|---|---|
| SSH "Connection closed" | hPanel mein SSH enable nahi |
| `git pull` kehta hai "local changes" | `git status` dekhein; server par code edit na karein |
| Page khali / purana design | Hissa 2 aur 3 dobara, phir `Ctrl + F5` |
| "Vite manifest" error | Build upload nahi hui (Hissa 3) |
| `proc_open` error | Composer ke saath `--no-scripts` lagana bhool gaye |
| 500 error | Log dekhein, phir `$PHP artisan optimize:clear` |

**Kabhi na chalayein:** `migrate:fresh`, `migrate:refresh`, `db:wipe` (sara data ud jata hai) aur `db:seed` (test accounts ban jate hain).
