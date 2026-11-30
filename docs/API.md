# Smart Attendance – API

There is one JSON API endpoint: **check-in**, called by the laptop agent. The admin panel and dashboards use session-based web routes, listed at the end.

| | |
| --- | --- |
| Base URL (local) | `http://localhost:8000/api` |
| Base URL (production) | `https://YOUR-SERVER.com/api` |
| Authentication | Device token: `Authorization: Bearer <device-token>` |
| Format | JSON or form body in, JSON out |
| Rate limit | 30 requests per minute per device token, 600 per minute per IP address |

## Authentication

Each laptop has its own secret token. The admin creates it in **Devices → Register device**, where it is shown once. The server stores only its SHA-256 hash and uses it to find the laptop and its employee.

A token stops working when the device is disabled, removed, or given a new token.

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
  "late_minutes": 100
}
```

**`200 OK`** – already checked in today; the values are those of the first check-in

```json
{
  "message": "Already checked in today.",
  "employee": "Ali Khan",
  "date": "2026-11-30",
  "check_in_at": "2026-11-30 10:40:26",
  "late_minutes": 100
}
```

| Field | Meaning |
| --- | --- |
| `employee` | Name of the employee who owns the device |
| `date` | Attendance day, in the office timezone |
| `check_in_at` | Check-in time, in the office timezone (`Asia/Karachi` by default) |
| `late_minutes` | Minutes after office start; `0` means on time (grace period included) |

### Errors

| Status | `message` | Cause |
| --- | --- | --- |
| `401` | `Invalid or inactive device token.` | Token missing, wrong or replaced, or the device is disabled |
| `403` | `Not connected to an office network.` | No active Office Wi-Fi row matches both the SSID and the BSSID |
| `403` | `Request did not come from the office network.` | `ATTENDANCE_CHECK_PUBLIC_IP=true` and the request IP differs from that network's public IP |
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

### Order of checks

1. Rate limit (`429`)
2. Device token (`401`)
3. Body validation (`422`)
4. Office Wi-Fi: SSID + BSSID (`403`)
5. Public IP, when enabled (`403`)
6. Save the check-in (`201`), or return today's existing one (`200`)

### Rate limit

Each **device token** gets 30 requests per minute, so one laptop cannot use up another's limit. On top of that, each **IP address** gets 600 requests per minute, shared by all laptops on the same office connection; this stops someone from trying many tokens. Failed requests count towards both limits.

Responses that pass the limiter, and the `429` itself, carry `X-RateLimit-Limit` and `X-RateLimit-Remaining`. A `429` also carries `Retry-After` (seconds to wait) and `X-RateLimit-Reset`.

### Security notes

- Use HTTPS in production: the token is sent with every request.
- The SSID and BSSID are reported by the laptop, so someone holding a valid token could fake them. The public IP check is what the server can verify itself; turn it on in production.
- Behind a proxy or load balancer, configure Laravel's trusted proxies, or the IP check sees the proxy's address.

## What the laptop agent does with each response

| Response | `checkin.ps1` |
| --- | --- |
| `200`, `201` | Done for today; does not call again |
| `401` | Logs "Device token rejected" and stops |
| `403` | Logs "Not an office network" and stops until the next trigger |
| `422` | Logs "Server rejected the request" and stops |
| Anything else (including `429` and no connection) | Retries every 10 seconds, up to 6 attempts |

## Web routes (not a JSON API)

These need a logged-in browser session and a CSRF token. Pages are rendered with Inertia, and form actions answer with a redirect. They cannot be called with a device token.

**Any logged-in user**

| Method | URL | Purpose |
| --- | --- | --- |
| GET | `/dashboard` | Admin or employee dashboard, depending on role |

**Admin only** (employees get `403`)

| Method | URL | Purpose | Fields |
| --- | --- | --- | --- |
| GET | `/admin/employees` | List employees, 15 per page | `search` (optional) |
| GET | `/admin/employees/create` | Add form | |
| POST | `/admin/employees` | Add an employee | `name`, `email`, `password`, `employee_code` (optional) |
| GET | `/admin/employees/{employee}/edit` | Edit form | |
| PUT / PATCH | `/admin/employees/{employee}` | Update an employee | Same; an empty `password` keeps the current one |
| DELETE | `/admin/employees/{employee}` | Delete, with their devices and attendance | |
| GET | `/admin/devices` | List devices | |
| POST | `/admin/devices` | Register a device; the token is shown once | `user_id`, `name` |
| PATCH | `/admin/devices/{device}` | Enable or disable | `is_active` |
| POST | `/admin/devices/{device}/regenerate-token` | New token; the old one stops working | |
| DELETE | `/admin/devices/{device}` | Remove a device | |
| GET | `/admin/networks` | List office Wi-Fi | |
| POST | `/admin/networks` | Add a Wi-Fi | `name`, `ssid`, `bssid`, `public_ip` (optional), `is_active` |
| PUT / PATCH | `/admin/networks/{network}` | Update a Wi-Fi | Same |
| DELETE | `/admin/networks/{network}` | Remove a Wi-Fi | |
| GET | `/admin/attendance` | Monthly report | `month` (`YYYY-MM`), `user_id` (both optional) |

Login, password and profile routes come from the Laravel starter kit: see `routes/auth.php` and `routes/settings.php`.
