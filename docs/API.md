# Smart Attendance – API

The laptop agent calls four JSON endpoints with a device token (**check-in**, **heartbeat**, **networks**, **error**) and one without a token (**enroll**). Three public routes serve the install scripts. The admin panel and dashboards use session-based web routes, listed at the end.

| | |
| --- | --- |
| Base URL (local) | `http://localhost:8000/api` |
| Base URL (production) | `https://YOUR-SERVER.com/api` |
| Authentication | Device token: `Authorization: Bearer <device-token>` (not for `enroll`) |
| Format | JSON or form body in, JSON out |
| Rate limit | Token endpoints: 30 requests per minute per device token, 600 per minute per IP address. `enroll`: 10 per minute per IP address |

Bruno requests for every endpoint below are in `bruno/`.

## Authentication

Each laptop has its own secret token. The admin never sees it: **Devices → Register device** gives a one-line install command, and the token is created when the laptop runs that command (see [Enroll](#enroll)). The server stores only its SHA-256 hash and uses it to find the laptop and its employee.

A token stops working when the device is disabled, removed, or given a new token (running a new install command replaces the old token).

## Check in

```
POST /api/attendance/check-in
```

Records today's check-in for the employee who owns the device. Calling it again on the same day is safe: the first check-in is kept.

**Headers**

| Header | Required | Value |
| --- | --- | --- |
| `Authorization` | Yes | `Bearer <device-token>` |
| `Accept` | Yes | `application/json` |
| `Content-Type` | For a JSON body | `application/json` |

Without the `Accept` header, a validation error comes back as a `302` redirect instead of `422` JSON.

**Body**

| Field | Type | Rules | Example |
| --- | --- | --- | --- |
| `ssid` | string | Required, max 64 | `Office WiFi` |
| `bssid` | string | Required, max 17. Upper or lower case, `:` or `-` | `aa:bb:cc:dd:ee:ff` |
| `receipt` | string | Optional. The `receipt` from an earlier check-in response; an invalid one is ignored | `1764500000.9f2c...` |

The client never sends the employee, date or time. The server takes the employee from the token and the time from its own clock.

**Example: curl**

```bash
curl -X POST http://localhost:8000/api/attendance/check-in \
  -H "Authorization: Bearer YOUR_DEVICE_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"ssid":"Office WiFi","bssid":"aa:bb:cc:dd:ee:ff"}'
```

**Example: PowerShell**

```powershell
$headers = @{ Authorization = 'Bearer YOUR_DEVICE_TOKEN'; Accept = 'application/json' }
$body    = @{ ssid = 'Office WiFi'; bssid = 'aa:bb:cc:dd:ee:ff' }
Invoke-RestMethod -Method Post -Uri 'http://localhost:8000/api/attendance/check-in' -Headers $headers -Body $body
```

### Success

**`201 Created`** – first check-in of the day

```json
{
  "message": "Checked in.",
  "employee": "Ali Khan",
  "date": "2026-11-30",
  "check_in_at": "2026-11-30 10:40:26",
  "late_minutes": 100,
  "receipt": "1764500426.9f2c..."
}
```

**`200 OK`** – already checked in today; the values are those of the first check-in (`message` is `Already checked in today.`)

| Field | Meaning |
| --- | --- |
| `employee` | Name of the employee who owns the device |
| `date` | Attendance day, in the office timezone |
| `check_in_at` | Check-in time, in the office timezone (`Asia/Karachi` by default) |
| `late_minutes` | Minutes after office start; `0` means on time (grace period included) |
| `receipt` | Signed proof of this check-in time. The agent keeps it and sends it back, so if the server loses today's row, the next check-in restores it with the original time. It cannot be forged without the server's key |

### Errors

| Status | `message` | Cause |
| --- | --- | --- |
| `401` | `Invalid or inactive device token.` | Token missing, wrong or replaced, or the device is disabled |
| `403` | `Not connected to an office network.` | No active Office Wi-Fi row matches both the SSID and the BSSID |
| `403` | `Connected to home Wi-Fi; check-in skipped.` (also `"result": "home_network"`) | The SSID and BSSID match one of this employee's Home Wi-Fi rows |
| `403` | `Request did not come from the office network.` | `ATTENDANCE_CHECK_PUBLIC_IP=true`, the network has a public IP, and the request IP differs |
| `403` | `Today is a day off.`, `Today is a holiday.`, `You are on leave today.` or `Outside office hours.` (all with `"result": "outside_hours"`) | New check-ins are accepted from 1 hour before the employee's start time until their end time, and not on their days off, company holidays or leave. Does not apply when a valid `receipt` is sent |
| `405` | `The GET method is not supported for route ...` | Wrong HTTP method; use `POST` |
| `422` | `The ssid field is required. ...` | `ssid` or `bssid` missing or too long |
| `429` | `Too Many Attempts.` | Rate limit reached |

Validation error example (`422`):

```json
{
  "message": "The ssid field is required. (and 1 more error)",
  "errors": {
    "ssid": ["The ssid field is required."],
    "bssid": ["The bssid field is required."]
  }
}
```

Check-in attempts, rejected ones too, are written to the check-in log (Admin → Logs). Requests with a bad token are logged at most 5 per hour per IP address.

### Order of checks

1. Rate limit (`429`)
2. Device token (`401`)
3. Body validation (`422`)
4. Office Wi-Fi: SSID + BSSID (`403`; a Home Wi-Fi match gets its own `403` message)
5. Public IP, when enabled (`403`)
6. Today's attendance already exists: return it (`200`)
7. Office hours and days off, unless a valid receipt is sent (`403`)
8. Save the check-in (`201`)

### Rate limit

The token endpoints (check-in, heartbeat, networks, error) share one limit. Each **device token** gets 30 requests per minute, so one laptop cannot use up another's limit. On top of that, each **IP address** gets 600 requests per minute, shared by all laptops on the same office connection; this stops someone from trying many tokens. Failed requests count towards both limits.

Responses that pass the limiter, and the `429` itself, carry `X-RateLimit-Limit` and `X-RateLimit-Remaining`. A `429` also carries `Retry-After` (seconds to wait) and `X-RateLimit-Reset`.

## Heartbeat

```
POST /api/attendance/heartbeat
```

"I am still in the office". The agent sends it every 10 minutes after check-in, while the laptop is on an office Wi-Fi and someone is using it. The last heartbeat of the day becomes the check-out time (a time the admin entered by hand is never overwritten). It also marks the device as seen and clears an old agent error. It is not written to the check-in log.

**Body**: `ssid` (required, max 64) and `bssid` (required, max 17), same as check-in.

**`200 OK`**

```json
{ "checked_in_today": true }
```

`checked_in_today` is `false` when the server has no attendance for today (for example the row was deleted). The agent then calls check-in again, with its receipt.

| Status | Cause |
| --- | --- |
| `401` | Invalid or inactive device token |
| `403` `Not connected to an office network.` | The Wi-Fi is not an active office Wi-Fi, or the public IP check failed |
| `422` | `ssid` or `bssid` missing or too long |
| `429` | Rate limit reached |

## Networks

```
GET /api/agent/networks
```

The Wi-Fi lists the agent caches (it refreshes them every 6 hours), so it can skip Home and unknown Wi-Fi without calling the server. No body.

**`200 OK`**

```json
{
  "office": [
    { "name": "Main office", "type": "office", "ssid": "Office WiFi", "bssid": "aa:bb:cc:dd:ee:ff" }
  ],
  "home": [
    { "name": "Ali Home 5G", "ssid": "Home WiFi", "bssid": "11:22:33:44:55:66" }
  ],
  "synced_at": "2026-11-30T05:40:26+00:00",
  "checked_in_today": true
}
```

| Field | Meaning |
| --- | --- |
| `office` | Active office Wi-Fi rows (`type` is `office`, `office_secondary` or `backup`), shared by all staff |
| `home` | Only this employee's active Home Wi-Fi rows (and global ones); `type` is left out |
| `synced_at` | Server time of this answer |
| `checked_in_today` | Whether the employee already has attendance today |

Errors: `401`, `429`.

## Agent error

```
POST /api/agent/error
```

The agent reports why it cannot work (for example Windows Location is off), so the admin can see it on the Devices and Logs pages.

**Body**: `error` (required, string, max 500).

**`200 OK`**: `{ "received": true }`

The same message is stored and logged once an hour, however often the agent repeats it. It clears when the laptop next reaches the server from an office Wi-Fi. Errors: `401`, `422`, `429`.

## Enroll

```
POST /api/enroll
```

Swaps a one-time install code for the device's token. No `Authorization` header. Limit: 10 requests per minute per IP address.

**Body**: `code` (required, string). The code comes from the install command (`irm .../enroll/CODE | iex`): it works once and is valid for 15 minutes (`ATTENDANCE_ENROLL_TTL_MINUTES`). A new command for the same device replaces its earlier unused code.

**`200 OK`**

```json
{ "server_url": "https://YOUR-SERVER.com", "token": "…" }
```

This call rotates the token: the device's old token stops working immediately, and the new one is not shown anywhere else.

| Status | `message` | Cause |
| --- | --- | --- |
| `410` | `Enrollment code is invalid or expired.` | Unknown, already used or expired code |
| `403` | `This device is disabled. Ask your admin.` | The device is disabled |
| `422` | `The code field is required.` | `code` missing or not a string |
| `429` | `Too Many Attempts.` | Rate limit reached |

## Public script routes

No authentication. They return plain text (`text/plain`).

| Method | URL | Purpose |
| --- | --- | --- |
| GET | `/enroll/{code}` | The PowerShell bootstrapper behind the install command. It does not use up the code. An invalid or expired code still answers `200`, with a script that prints an error. Limit: 30 per minute per IP address |
| GET | `/agent/install.ps1` | The installer, downloaded by the bootstrapper (`404` if the file is missing) |
| GET | `/agent/checkin.ps1` | The check-in script, downloaded by the bootstrapper (`404` if the file is missing) |

## What the laptop agent does

The scheduled task runs `checkin.ps1` every 10 minutes, at logon, and when Windows connects to a Wi-Fi. It does nothing when nobody has used the keyboard or mouse for 15 minutes.

| Response to check-in | `checkin.ps1` |
| --- | --- |
| `200`, `201` | Done for today; stores the `receipt` |
| `401` | Logs "Device token rejected" and stops |
| `403` | Logs why (outside office hours, home Wi-Fi, or not an office network) and stops until the next trigger |
| `422` | Logs "Server rejected the request" and stops |
| Anything else (including `429` and no connection) | Retries every 10 seconds, up to 6 attempts |

After today's check-in, each run only sends a heartbeat. If the heartbeat says `checked_in_today: false`, it checks in again. A failed script run sends the message to **Agent error**.

### Security notes

- Use HTTPS in production: the token is sent with every request.
- The SSID and BSSID are reported by the laptop, so someone holding a valid token could fake them, from anywhere. The public IP check is what the server can verify itself. It is off by default (`ATTENDANCE_CHECK_PUBLIC_IP`) and only applies to Wi-Fi rows that have a public IP, so turn it on and fill the IP in production. It covers check-in and heartbeat.
- Behind a proxy or load balancer, configure Laravel's trusted proxies, or the IP check sees the proxy's address.

## Web routes (not a JSON API)

These need a logged-in browser session and a CSRF token (except the public pages). Pages are rendered with Inertia, and form actions answer with a redirect. They cannot be called with a device token.

**Public**

| Method | URL | Purpose |
| --- | --- | --- |
| GET | `/` | Home page |
| GET | `/docs` | Setup guide; a logged-in user also sees their own devices |

**Any logged-in user**

| Method | URL | Purpose |
| --- | --- | --- |
| GET | `/dashboard` | Admin or employee dashboard, depending on role |

**Admin only** (employees get `403`)

| Method | URL | Purpose | Fields |
| --- | --- | --- | --- |
| GET | `/admin/employees` | List employees, 15 per page | `search` (optional) |
| GET | `/admin/employees/create` | Add form | |
| POST | `/admin/employees` | Add an employee | `name`, `email`, `password`, `employee_code` (optional, generated when empty), `shift_start`, `shift_end` (optional), `works_saturday` |
| GET | `/admin/employees/{employee}/edit` | Edit form | |
| PUT / PATCH | `/admin/employees/{employee}` | Update an employee | Same; an empty `password` keeps the current one |
| DELETE | `/admin/employees/{employee}` | Delete, with their devices and attendance | |
| GET | `/admin/devices` | List devices | |
| POST | `/admin/devices` | Register a device; answers with the install command | `user_id`, `name` |
| PATCH | `/admin/devices/{device}` | Enable or disable | `is_active` |
| POST | `/admin/devices/{device}/enrollment` | New install command; replaces the device's earlier unused one | |
| DELETE | `/admin/devices/{device}` | Remove a device | |
| GET | `/admin/networks` | List Wi-Fi networks | |
| POST | `/admin/networks` | Add a Wi-Fi | `name`, `type` (`office`, `office_secondary`, `backup`, `home`), `user_id` (Home only), `ssid`, `bssid`, `public_ip` (office types only, optional), `is_active` |
| PUT / PATCH | `/admin/networks/{network}` | Update a Wi-Fi | Same |
| DELETE | `/admin/networks/{network}` | Remove a Wi-Fi | |
| GET | `/admin/attendance` | Monthly report; with `user_id` also a calendar of that employee's month | `month` (`YYYY-MM`), `user_id` (both optional) |
| GET | `/admin/attendance/export` | CSV file, one row per employee per day up to today | `month` (`YYYY-MM`), `user_id` (both optional) |
| POST | `/admin/attendance` | Add attendance by hand | `user_id`, `date` (not in the future, one per employee and day), `check_in`, `check_out` (optional), `note` (optional) |
| PUT | `/admin/attendance/{attendance}` | Edit attendance | `check_in`, `check_out` (optional), `note` (optional) |
| GET | `/admin/holidays` | Company holidays | none |
| POST | `/admin/holidays` | Add a holiday | `date` (one per day), `name` |
| PUT | `/admin/holidays/{holiday}` | Edit a holiday | `date`, `name` |
| DELETE | `/admin/holidays/{holiday}` | Remove a holiday | none |
| GET | `/admin/leaves` | Employee leave | none |
| POST | `/admin/leaves` | Add leave | `user_id`, `start_date`, `end_date` (not before start), `note` (optional) |
| PUT | `/admin/leaves/{leave}` | Edit leave | same as add |
| DELETE | `/admin/leaves/{leave}` | Remove leave | none |
| GET | `/admin/logs` | Check-in log, 25 per page | `result`, `only_errors` (both optional) |

Login, password and profile routes come from the Laravel starter kit: see `routes/auth.php` and `routes/settings.php`.
