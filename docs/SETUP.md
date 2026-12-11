# Smart Attendance – Setup Guide

Smart Attendance checks an employee in automatically when their registered laptop connects to the office Wi-Fi. The server runs Laravel 12 + Vue (Inertia), and each laptop runs a small PowerShell script from Task Scheduler.

## Overview

**Daily flow:**

1. The laptop connects to the office Wi-Fi, or the user logs on.
2. About 10 seconds later, Task Scheduler runs `checkin.ps1`.
3. The script reads the SSID and BSSID with `netsh wlan show interfaces`.
4. It sends the device token + SSID + BSSID to the server.
5. The server checks: valid token, active device, office Wi-Fi, and in production the public IP.
6. The first check-in of the day is saved, with its late minutes.

**Requirements:**

| Where | What |
| --- | --- |
| Server (WSL Ubuntu) | PHP 8.2+, Composer, Node.js LTS, MySQL |
| Employee laptop | Windows 10/11 (English), PowerShell 5.1, Location permission on |
| Production | HTTPS domain, office router SSID, BSSID and public IP |

**Project folder:** `~/projects/smart-attendance` (WSL). The laptop agent is in `agent/windows/`.

## 1. Server setup (WSL Ubuntu)

Do these steps once. Run every command in the **WSL terminal**.

**1.1 Go to the project and install packages**

```bash
cd ~/projects/smart-attendance
composer install
npm install
```

On a fresh copy of the project, first run `cp .env.example .env` and `php artisan key:generate`.

**1.2 Start MySQL and create the database**

```bash
sudo service mysql start
sudo mysql
```

At the MySQL prompt (choose your own password):

```sql
CREATE DATABASE smart_attendance;
CREATE USER 'attendance_user'@'localhost' IDENTIFIED BY 'YOUR_PASSWORD';
GRANT ALL PRIVILEGES ON smart_attendance.* TO 'attendance_user'@'localhost';
EXIT;
```

A separate user is needed because Ubuntu's MySQL `root` user does not accept password logins.

**1.3 Configure `.env`**

```
APP_NAME="Smart Attendance"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_attendance
DB_USERNAME=attendance_user
DB_PASSWORD=YOUR_PASSWORD

ATTENDANCE_TIMEZONE=Asia/Karachi
ATTENDANCE_OFFICE_START=09:00
ATTENDANCE_OFFICE_END=19:00
ATTENDANCE_GRACE_MINUTES=15
ATTENDANCE_CHECK_PUBLIC_IP=false
```

Put any value that contains a space (like the app name) in quotes `"..."`, or `.env` fails to parse.

**1.4 Create the tables and test data**

```bash
php artisan migrate
php artisan db:seed
```

The seeder creates an admin, a test employee (`EMP-001`), the testing Wi-Fi and a test laptop. The logins are in the comment at the top of `database/seeders/DatabaseSeeder.php`. The test laptop's token is saved to `storage/app/private/test-device-token.txt`.

**1.5 Start the server**

```bash
composer run dev
```

Open `http://localhost:8000` in the browser. `localhost:5173` is the Vite server, not the app.

## 2. Admin panel setup

Log in with the admin account. The sidebar has four pages under **Admin**: Employees, Devices, Office Wi-Fi and Attendance.

**2.1 Add the office Wi-Fi**

On a laptop connected to the office Wi-Fi, run this in **Windows PowerShell**:

```powershell
netsh wlan show interfaces
```

Note the `SSID` and `AP BSSID` from the output. For the public IP:

```powershell
Invoke-RestMethod https://api.ipify.org
```

Then open **Office Wi-Fi → Add Wi-Fi**, pick the **Network type** (`Primary Office`, `2nd Office`, `Backup Wi-Fi`, or `Home Wi-Fi` assigned to an employee), enter the name, SSID, BSSID and optional public IP, and save. Every router or access point has its own BSSID (2.4 GHz and 5 GHz too), so add one row for each. You can add multiple `Home Wi-Fi` networks for an employee; their laptop agent skips check-in automatically when connected to those networks.

**2.2 Add an employee**

In **Employees → Add employee**, enter the name, email, employee code (optional) and password. The employee logs in with this email and password to see their attendance. Only the admin can add employees; there is no public sign-up.

**2.3 Register a laptop (device)**

1. Open **Devices → Register device**.
2. Pick the employee and name the laptop (for example "Dell Latitude 5420").
3. Click **Register**. A dialog shows the token; click **Copy** and keep it.
4. The token is never shown again. If it is lost, click 🔑 (New token) to make a new one; the old token stops working.

The database stores only a SHA-256 hash of the token, never the token itself.

**2.4 Device actions**

| Button | What it does |
| --- | --- |
| Terminal (Install command) | Create a single-use, 15-minute `irm .../enroll/CODE \| iex` command for the laptop |
| Power | Disable or enable the device (a disabled laptop cannot check in) |
| 🔑 New token | Create a new token; the old one stops working immediately |
| Delete | Remove the device |

## 3. Installing the agent on a laptop

Do this once on each employee's laptop, **signed in to that employee's Windows account**. No admin rights are needed.

**3.1 Turn on location permission**

Settings → Privacy & security → Location → turn on **Let desktop apps access your location**. Without it, Windows 11 hides the Wi-Fi SSID and BSSID.

**3.2 Install (one-line command)**

1. In the admin panel under **Devices**, click the **Install command** (`>_`) button on that laptop's row and copy the command.
2. On the employee's laptop, open **Windows PowerShell**, paste the command, and press Enter:

```powershell
irm https://<server>/enroll/<CODE> | iex
```

The command works once and expires after 15 minutes (`ATTENDANCE_ENROLL_TTL_MINUTES`). It automatically exchanges the code for a fresh device token, downloads `checkin.ps1` and `install.ps1`, saves `config.json`, registers the scheduled task, and runs a first check-in.

The output should end with `Checked in.` (on office Wi-Fi) or `Not an office network` (on any other Wi-Fi).

**Manual fallback** (if needed instead of the one-liner): copy the `agent/windows` folder to the laptop, open **Windows PowerShell** in that folder and run:

```powershell
Set-ExecutionPolicy -Scope Process Bypass -Force
.\install.ps1
```

The installer asks for the **server URL** and the **device token** (manual method only; the one-line install command above sets this up by itself); paste them and press Enter. The first line only allows scripts in this PowerShell window and changes nothing permanently.

**Local testing** (server in WSL on the same laptop, test token from the seeder):

```powershell
cd \\wsl.localhost\Ubuntu\home\sarmadflutterdev\projects\smart-attendance\agent\windows
Set-ExecutionPolicy -Scope Process Bypass -Force
.\install.ps1 -Local
```

`-Local` uses `http://localhost:8000` and reads the test token from the project, so nothing is asked.

**What the installer does:**

- Copies `checkin.ps1` to `%LOCALAPPDATA%\SmartAttendance`
- Saves the server URL and token in `config.json` (readable only by that user)
- Creates a scheduled task named "SmartAttendance Check-in"
- Runs a first check-in right away

A laptop holds one token at a time. Running the installer again replaces the old token.

**3.3 Check that it works**

```powershell
.\status.ps1
```

This runs the check-in now and shows the last 5 log lines. For a real test, disconnect and reconnect the Wi-Fi, wait about 30 seconds, then run `.\status.ps1 -LogOnly`; a new line means the task ran by itself.

**3.4 Uninstall**

```powershell
.\uninstall.ps1
```

This removes the task and the `%LOCALAPPDATA%\SmartAttendance` folder.

## 4. Settings and rules

The office runs 9:00 AM to 7:00 PM, and a check-in up to 9:15 AM counts as on time. All of this is set in `.env`; run `php artisan config:clear` after changing it.

| `.env` variable | Default | Meaning |
| --- | --- | --- |
| `ATTENDANCE_TIMEZONE` | `Asia/Karachi` | Days and office hours are counted in this timezone |
| `ATTENDANCE_OFFICE_START` | `09:00` | Office start time |
| `ATTENDANCE_OFFICE_END` | `19:00` | Office end time (only shown on screen for now) |
| `ATTENDANCE_GRACE_MINUTES` | `15` | Minutes after start that still count as on time |
| `ATTENDANCE_CHECK_PUBLIC_IP` | `false` | When `true`, the request must come from the office public IP |
| `ATTENDANCE_ENROLL_TTL_MINUTES` | `15` | How long a one-line install command stays valid (in minutes) |

**How late is counted:** up to 9:15 is On time. After 9:15 it is Late, counted from 9:00 (9:40 = 40m late). Late minutes are saved at check-in, so changing office hours later does not change old records.

**How long a check-in takes:**

| When | Timing |
| --- | --- |
| Wi-Fi connects | About 10–15 seconds later |
| Internet is slow to come up | Retries every 10 seconds, up to 6 times (about 1 minute) |
| Laptop already on Wi-Fi and the user logs on | 30 seconds after logon |
| Already checked in today | The script does not call the server again |

The check-in time comes from the server's clock, not the laptop's.

## 5. Production checklist

Do all of this before going live in the office:

- [ ] Deploy the server on an HTTPS domain (never send the token over plain `http://`)
- [ ] In the production `.env`, set `APP_ENV=production`, `APP_DEBUG=false` and your `APP_URL`
- [ ] Set `ATTENDANCE_CHECK_PUBLIC_IP=true` in `.env`
- [ ] Build the frontend: `npm run build`
- [ ] Run migrations: `php artisan migrate --force` (skip `db:seed` in production, or delete the test users afterwards)
- [ ] Create your admin with `php artisan admin:create` (it asks for name, email and password), and delete the test admin if you ran the seeder
- [ ] Add every office router's SSID, BSSID and public IP under **Office Wi-Fi**, and remove "Testing Wi-Fi"
- [ ] Add each employee, register their device, and run its one-line **Install command** (from **Devices**) on their laptop
- [ ] Put the project in git and keep a backup

## 6. Troubleshooting

Always start with the laptop's log:

```powershell
Get-Content $env:LOCALAPPDATA\SmartAttendance\checkin.log -Tail 20
```

**Log messages:**

| Message | Meaning | What to do |
| --- | --- | --- |
| `Checked in.` / `Already checked in today` | All good | Nothing |
| `Not an office network` (403) | The Wi-Fi is not in the Office Wi-Fi list, or the public IP does not match | Check the SSID/BSSID in the admin panel |
| `Device token rejected` (401) | Wrong token, device disabled, or a new token was made | Ask the admin for a new install command and run it |
| `Server not reachable yet` | No internet or the server is down | Retries on its own; check that the server is running |
| `Windows blocked Wi-Fi details` | Location permission is off | See step 3.1 |

**Common problems:**

| Problem | Fix |
| --- | --- |
| `laravel: command not found` | The installer is not needed; the project already exists |
| `.env` parse error ("unexpected whitespace") | Quote values with spaces: `APP_NAME="Smart Attendance"` |
| Browser shows the Vite page | Open `localhost:8000` instead of `localhost:5173` |
| Attendance goes to the wrong employee | Check on the Devices page whose token is installed on that laptop |
| Employee shows "Absent" although the laptop is on | Is a device registered for them? Was it installed on the laptop? Check the log |
| 403 Forbidden on an admin page | The signed-in user is an employee; log in with the admin account |
| Laptop stayed on Wi-Fi overnight, no check-in in the morning | The task only runs on Wi-Fi connect and logon; reconnect the Wi-Fi or run `.\status.ps1` |

**Useful commands** (in the `agent/windows` folder, after `Set-ExecutionPolicy -Scope Process Bypass -Force`):

| Command | What it does |
| --- | --- |
| `.\status.ps1` | Runs the check-in now and shows the last log lines |
| `.\status.ps1 -LogOnly` | Shows the log without running anything |
| `.\install.ps1` | Re-install, or switch to a new token or server URL |
| `.\uninstall.ps1` | Removes the agent from the laptop |
