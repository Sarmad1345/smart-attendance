# Spec: One-line agent install (enrollment)

> **For the implementer (e.g. Antigravity):** build exactly what is described here.
> Keep the existing check-in API and admin panel working. Do not hardcode the
> server domain anywhere — always use `config('app.url')` / `APP_URL`.
> Target server: Hostinger shared hosting (hPanel), temporary domain for now,
> real domain later (so the only thing that changes later is `APP_URL`).

## 1. Goal

Replace the current 6-step manual agent install on an employee laptop with **one
line** the employee pastes into Windows PowerShell:

```powershell
irm https://<server>/enroll/AB12CD | iex
```

- No folder copy, no `Set-ExecutionPolicy` line, no typing the server URL, no
  pasting the device token.
- The admin generates this command per device from the **Devices** page.
- `AB12CD` is a short, single-use, 15-minute **enrollment code**.

## 2. Current state (already built — do not break)

- `POST /api/attendance/check-in` — device-token auth, Wi-Fi (SSID+BSSID) check,
  optional public-IP check, one attendance row per employee per day, late minutes.
- `AuthenticateDevice` middleware: `Authorization: Bearer <token>`, matches
  `devices.token_hash` (SHA-256 of the plain token), active devices only.
- `Device::register(User, name)` returns `[device, plainToken]`; only the hash is
  stored. `Device::hashToken($plain)`, `Device::regenerate` via
  `DeviceController@regenerateToken`.
- Admin Devices page: `resources/js/pages/admin/devices/Index.vue`
  (register, enable/disable, new token, delete; token shown once via flash
  `deviceToken`).
- Check-in attempt logging to `check_in_logs` + admin **Logs** page.
- Agent files in `agent/windows/`: `install.ps1`, `checkin.ps1`, `status.ps1`,
  `uninstall.ps1`. `install.ps1` already accepts `-ServerUrl`, `-Token`,
  `-NoRun`, `-Local`. It copies `checkin.ps1` from its own folder (`$PSScriptRoot`),
  writes `config.json`, locks it down with `icacls`, registers the
  "SmartAttendance Check-in" scheduled task, and runs a first check-in.

**Key constraint:** the plain device token is never stored, only its hash. So the
enrollment flow must **generate (rotate) the token at exchange time** and return
the fresh plain token to the laptop — it cannot read back an existing token.

## 3. Database

New migration `database/migrations/<timestamp>_create_device_enrollments_table.php`:

```php
Schema::create('device_enrollments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('device_id')->constrained()->cascadeOnDelete();
    $table->string('code', 24)->unique();     // the secret in the URL
    $table->timestamp('expires_at');
    $table->timestamp('consumed_at')->nullable();
    $table->timestamp('created_at')->nullable();
});
```

- Only `created_at` is needed (`const UPDATED_AT = null` on the model).
- One usable (unused + unexpired) enrollment per device at a time: when the admin
  generates a new code, delete/expire any previous unused rows for that device.

New model `app/Models/DeviceEnrollment.php`:

- `const UPDATED_AT = null;`
- `fillable`: `device_id`, `code`, `expires_at`, `consumed_at`
- casts: `expires_at`, `consumed_at` => `datetime`
- `device()` belongsTo `Device`
- `isUsable(): bool` => `consumed_at === null && expires_at->isFuture()`
- static `newCodeFor(Device $device): self`:
  - delete previous unused rows for the device
  - `code = Str::upper(Str::random(10))` — regenerate until unique
  - `expires_at = now()->addMinutes(config('attendance.enroll_ttl_minutes', 15))`
  - save and return

Add to `config/attendance.php`:

```php
'enroll_ttl_minutes' => (int) env('ATTENDANCE_ENROLL_TTL_MINUTES', 15),
```

## 4. Routes

### 4.1 Public (no session auth) — in `routes/web.php`, outside the auth group

```php
// Serves the PowerShell bootstrapper the employee runs with: irm .../enroll/CODE | iex
Route::get('enroll/{code}', [EnrollController::class, 'script'])
    ->middleware('throttle:enroll-script')->name('enroll.script');

// Serves the agent scripts so the bootstrapper can download them.
Route::get('agent/install.ps1', [EnrollController::class, 'installScript'])->name('agent.install');
Route::get('agent/checkin.ps1', [EnrollController::class, 'checkinScript'])->name('agent.checkin');
```

### 4.2 Public API — in `routes/api.php`, NOT behind `AuthenticateDevice`

```php
Route::post('enroll', [EnrollController::class, 'exchange'])
    ->middleware('throttle:enroll-exchange')->name('api.enroll');
```

### 4.3 Admin — in `routes/web.php` admin group

```php
Route::post('devices/{device}/enrollment', [DeviceController::class, 'enrollment'])
    ->name('devices.enrollment');
```

### 4.4 Rate limiters — in `AppServiceProvider::boot()`

```php
RateLimiter::for('enroll-script',   fn (Request $r) => Limit::perMinute(30)->by('ip:'.$r->ip()));
RateLimiter::for('enroll-exchange', fn (Request $r) => Limit::perMinute(10)->by('ip:'.$r->ip()));
```

## 5. Controller: `app/Http/Controllers/EnrollController.php`

### `script(string $code)` — GET /enroll/{code}

- Find `DeviceEnrollment` by `code`. If missing / not usable → return a PowerShell
  snippet that just prints an error and exits (status 200 so `iex` runs it and the
  user sees a clear message), e.g. `Write-Host 'This install link is invalid or has expired. Ask your admin for a new one.'`.
  (Do **not** consume the code here.)
- Otherwise return `response($ps)->header('Content-Type', 'text/plain')` where
  `$ps` is the **bootstrapper** below, with `$base` = `config('app.url')` and
  `$code` injected.

Bootstrapper served (fill `{BASE}` and `{CODE}` server-side):

```powershell
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$base = '{BASE}'            # from config('app.url'), no trailing slash
$code = '{CODE}'
Write-Host 'Setting up Smart Attendance...'
try {
    $resp = Invoke-RestMethod -Uri "$base/api/enroll" -Method Post `
        -Headers @{ Accept = 'application/json' } -Body @{ code = $code } -TimeoutSec 20
} catch {
    Write-Host 'Could not enroll. The link may be expired or already used. Ask your admin for a new command.' -ForegroundColor Red
    return
}
$tmp = Join-Path $env:TEMP 'smart-attendance-agent'
New-Item -ItemType Directory -Path $tmp -Force | Out-Null
Invoke-WebRequest -Uri "$base/agent/checkin.ps1" -OutFile (Join-Path $tmp 'checkin.ps1') -UseBasicParsing
Invoke-WebRequest -Uri "$base/agent/install.ps1" -OutFile (Join-Path $tmp 'install.ps1') -UseBasicParsing
& (Join-Path $tmp 'install.ps1') -ServerUrl $resp.server_url -Token $resp.token
```

### `exchange(Request $request)` — POST /api/enroll

- Validate `code` required string.
- Find `DeviceEnrollment` by `code` with its `device`.
- If not found / not usable → `410` JSON `{ "message": "Enrollment code is invalid or expired." }`.
- If `device` is not active → `403` JSON `{ "message": "This device is disabled. Ask your admin." }`.
- Otherwise, inside a DB transaction:
  - `$plain = Str::random(48); $device->token_hash = Device::hashToken($plain); $device->save();`
  - `$enrollment->consumed_at = now(); $enrollment->save();`
  - (optional) log a `check_in_logs` row with result like `enrolled` — **optional**, skip if it complicates.
- Return `200` JSON:
  ```json
  { "server_url": "<config('app.url')>", "token": "<plain>" }
  ```

### `installScript()` / `checkinScript()` — GET /agent/*.ps1

- Return the contents of `base_path('agent/windows/install.ps1')` and
  `base_path('agent/windows/checkin.ps1')` with `Content-Type: text/plain`.
- These are the single source of truth; do not duplicate the scripts.

## 6. Admin: `DeviceController@enrollment` + Devices page

### Controller

```php
public function enrollment(Device $device): RedirectResponse
{
    $enrollment = DeviceEnrollment::newCodeFor($device);
    $command = 'irm '.rtrim(config('app.url'), '/').'/enroll/'.$enrollment->code.' | iex';

    return back()
        ->with('success', 'Install command ready. It expires in '.config('attendance.enroll_ttl_minutes').' minutes.')
        ->with('installCommand', $command);   // shown once, like deviceToken
}
```

Add `installCommand` to the shared flash in
`app/Http/Middleware/HandleInertiaRequests.php` (same pattern as `deviceToken`),
and to `SharedData.flash` in `resources/js/types/index.ts`.

### Devices page (`resources/js/pages/admin/devices/Index.vue`)

- Add a row action button (icon e.g. `Terminal` or `Download`) titled
  **"Install command"** → `router.post(route('admin.devices.enrollment', device.id), {}, { preserveScroll: true })`.
- Watch `page.props.flash?.installCommand` (same as the existing `deviceToken`
  watcher) and show a dialog with:
  - the one-line command in a `<code>` block (break-all),
  - a **Copy** button (reuse the existing copy pattern),
  - a note: "Runs on the employee's laptop in Windows PowerShell. Expires in N minutes, works once."
- Keep the existing "New token" and token dialog as they are (manual fallback).

## 7. `install.ps1` changes

Minimal — it already accepts `-ServerUrl` and `-Token` and copies `checkin.ps1`
from `$PSScriptRoot`. Verify:

- When called as `install.ps1 -ServerUrl X -Token Y`, it must NOT prompt.
  (Current `while (-not $ServerUrl)` / `while (-not $Token)` loops are skipped when
  both are passed — good.)
- It copies `checkin.ps1` from `$PSScriptRoot` (the temp folder) — works because
  the bootstrapper downloads `checkin.ps1` into the same temp folder first.
- Keep the HTTPS warning for non-localhost `http://`.

No other change required. Local testing path (`install.ps1 -Local`) stays.

## 8. Security

- Enrollment code: 10 random chars, **single use**, **15 min** expiry, one usable
  per device. Consumed only by `POST /api/enroll`.
- Token is **rotated** on every enrollment (old token on that device stops working),
  so a leaked old command cannot reuse a token.
- `GET /enroll/{code}` never returns a token; it only returns the bootstrapper.
  The token is returned only by `POST /api/enroll`, once.
- Both public endpoints are rate-limited by IP.
- Production must be HTTPS (Hostinger gives free SSL on the temp domain too). Over
  plain http the code+token travel unencrypted — acceptable only on localhost.
- `/agent/*.ps1` are public static scripts (no secrets in them) — fine.

## 9. Hostinger (shared / hPanel) deployment notes

- Build Vite assets **locally** (`npm run build`) and upload `public/build`
  (Node is not available on shared hosting).
- Point the domain's document root to the Laravel `public/` folder (hPanel →
  domain settings), or use the standard `index.php` path adjustment.
- Create a MySQL DB + user in hPanel; put creds in `.env`.
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`,
  `APP_URL=https://<temp>.hostingersite.com`, `QUEUE_CONNECTION=sync`,
  `ATTENDANCE_CHECK_PUBLIC_IP=true` (once the office public IP is set).
- Run once via hPanel Terminal/SSH: `php artisan key:generate`,
  `php artisan migrate --force`, `php artisan admin:create`,
  `php artisan config:clear`.
- Enable free SSL for the temp domain in hPanel.
- Moving to the real domain later = change `APP_URL` + re-run the one-liner on
  laptops that were enrolled against the temp domain.

## 10. Test plan

1. `php artisan migrate` — `device_enrollments` table created.
2. Admin → Devices → **Install command** on a device → dialog shows
   `irm https://<server>/enroll/XXXX | iex`, copyable, with expiry note.
3. `GET /enroll/<valid code>` returns the bootstrapper text (Content-Type text/plain).
4. `POST /api/enroll {code:<valid>}` returns `{ server_url, token }`, marks the code
   consumed, and rotates the device token (old token now 401 on check-in).
5. `POST /api/enroll {code:<same>}` again → `410` (already used).
6. `POST /api/enroll {code:<expired>}` → `410`.
7. On a Windows laptop, paste the one-liner in PowerShell → it enrolls, installs the
   scheduled task, runs a first check-in; Logs page shows the attempt; Attendance
   shows the employee.
8. Disabled device → enroll exchange returns `403`.

## 11. Suggested branch & commits

- Branch: `feat/one-line-install` (off the current branch).
- Commits: (1) migration + model + config, (2) EnrollController + routes + rate
  limiters, (3) admin enrollment action + Devices dialog, (4) docs update in
  `docs/SETUP.md` describing the one-liner.
