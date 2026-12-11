# Attendance Window (8:40 start, evening check-out): Analysis, Edge Cases, Improvements

This document answers three questions:

1. Why does the system mark attendance before office time?
2. How good is the idea: the script starts at 8:40, stops once attendance is marked, and starts again shortly before office end?
3. Where can bugs appear, in the current system and in this idea, and what can be improved?

Everything is based on reading the project code (file names included).

> **Status update:** the analysis below describes the system **as it was when written**. Since then these were built
> (in code; deploy and agent reinstall still needed): the office-hours check-in window, per-employee timing and
> Saturday on/off, check-out via heartbeat, manual attendance add/edit, the idle check, restoring a lost attendance,
> rate-limited bad-token logging, and showing agent errors to the admin. Still open include holidays and leaves,
> multi-BSSID matching, agent self-update and the public IP check.

---

## FIXED: The script did not check the database in real time

**Problem:** After marking attendance, the agent wrote today's date to `last-checkin.txt` on the laptop. For the rest of the day it only looked at that file and **never asked the server**.

**How it was found:** Attendance was marked, then the database was cleared. It was not marked again that day. The log only said "Already checked in today, nothing to do."

**Impact:** If an admin deleted the attendance, or the database was cleared or restored, the employee showed as absent while the laptop believed the job was done.

**Fix:** The agent now sends a heartbeat every 10 minutes. If the server no longer has today's attendance, the agent sends it again, with a server-signed receipt that restores the original check-in time.

---

## 1. Short answers

| Question | Answer |
|---|---|
| Why is attendance marked before office time? | The server has **no time window at all**. Connecting to office Wi-Fi at any hour creates attendance. |
| Is the idea good? | **Yes, the direction is right**, but without 4 additions, staff who arrive early will be **missed** (section 3). |
| Where should the window be enforced? | **On the server** (the real decision), and also in the agent (to avoid useless requests). Agent-only can be bypassed by changing the laptop clock. |
| The evening part? | It means **check-out**. There was no check-out at all (section 4). |
| Biggest risk? | Leaving the laptop **switched on** in the office and going home (E1), and being marked present on weekends and holidays (E2). |

---

## 2. How the system worked (confirmed from code)

### The screenshot

| Date | Check-in | Status |
|---|---|---|
| Wed 09 Dec | **06:23 AM** | On time |
| Tue 08 Dec | **08:12 AM** | On time |

Both are **before** office start (9:00), and were **correct** under the rules at that time:

- [CheckInController.php](../app/Http/Controllers/Api/CheckInController.php) only checked the Wi-Fi (SSID + BSSID), **not the time**.
- [Attendance.php](../app/Models/Attendance.php) `lateMinutesFor()`: late = 0 up to 9:15, so anything before 9:00 is also "On time".
- `check_in_at` stores the time of the **first connection**, one row per day ([unique `user_id + date`](../database/migrations/2026_11_23_000004_create_attendances_table.php)).

### When the agent ran

The task in [install.ps1](../agent/windows/install.ps1) ran on three events:

1. Windows logon (30 second delay)
2. Wi-Fi connect (event 8001)
3. Network profile change (event 10000)

**There was no timed trigger.** That is the biggest problem in the next section.

### "Once marked, the script should not run again"

This already happened: [checkin.ps1](../agent/windows/checkin.ps1) wrote today's date to `last-checkin.txt` and exited without calling the server on later runs.

### Check-out

The `attendances.check_out_at` column existed but **nothing ever set it**.

---

## 3. Problems in the idea (fix these before building it)

### M1. Without a timed trigger, early arrivals are missed (most important)

Say the window opens at 8:40.

- Ali arrives at 8:15 and the laptop connects to Wi-Fi. The agent runs, sees the window is closed, and exits.
- At 8:40 there is no new event (Wi-Fi is already connected).
- **Ali is never marked**, unless the laptop restarts or reconnects.

**Fix:** a timed trigger that repeats every 10 minutes. `StartWhenAvailable` is already `true`, so a trigger missed during sleep runs on wake.

### M2. Do not enforce the window only in the agent

The agent uses the laptop clock (`Get-Date`). Changing the date or time would bypass the window, and a wrong clock would open it at the wrong time.

**Fix:** the server decides and returns an "outside hours" result that also appears in the logs.

### M3. Decide what happens to connections before the window

| Option | What happens | Opinion |
|---|---|---|
| A. Ignore, mark when the window opens | Someone arriving at 8:15 is checked in at 8:40 | **Simplest, recommended** |
| B. Server accepts and saves the real time | 6:23 AM entries continue | Same problem as before |
| C. Store early arrival in its own column | Both `arrived_at` and `check_in_at` | Only if HR needs the real arrival time |

### M4. The evening part

Confirmed: the script should run again shortly before office **off time** (for example 18:40 when off time is 19:00), which means **check-out**. If check-out is only collected after 6:40 PM, staff who leave at 4 PM never get a check-out.

---

## 4. Recommended design

### 4.1 Settings (`.env` and `config/attendance.php`)

| Setting | Example | Meaning |
|---|---|---|
| `ATTENDANCE_WINDOW_OPEN` | `08:40` | No check-in before this |
| `ATTENDANCE_OFFICE_START` | `09:00` | Lateness is counted from here |
| `ATTENDANCE_GRACE_MINUTES` | `15` | Already exists |
| `ATTENDANCE_WINDOW_CLOSE` | `19:00` | No check-in after this |
| `ATTENDANCE_OFFICE_END` | `19:00` | Already exists |
| `ATTENDANCE_CHECKOUT_FROM` | `18:40` | No check-out before this |

### 4.2 Server rules

1. Accept check-in only inside the window, in the **office timezone (Asia/Karachi)**.
2. New log results: `outside_window`, `non_working_day`.
3. Check working days and holidays (E2).
4. Check-out: see 4.4.
5. Send the window times and server time to the agent.

### 4.3 Agent (checkin.ps1 + install.ps1)

| Item | Change |
|---|---|
| Triggers | The existing 3 plus a repeat every 10 minutes |
| Early exit | Exit without calling the server when there is nothing to do |
| Clock | Compare with server time and log a difference over 5 minutes |
| Offline | Save to `pending.json` and send later (E10) |
| Activity check | Require keyboard or mouse input within the last 15 minutes (E1) |

### 4.4 Check-out (three options)

| Option | How | Good | Bad |
|---|---|---|---|
| **1. Heartbeat (recommended)** | While on office Wi-Fi, ping every few minutes. Check-out = last ping | Correct even for early leavers | More requests, fine for shared hosting |
| 2. Evening window only | Ping between 18:40 and 19:30 | Very few requests | **Early leavers get no check-out** |
| 3. Wi-Fi disconnect event | Ping on event 8003 | Real time | Often not fired on sleep or lid close |

### 4.5 Database changes

| Table | New |
|---|---|
| `attendances` | `source` (agent/manual), `note`, `edited_by` |
| `holidays` | `date`, `name` |
| `leaves` | `user_id`, `date_from`, `date_to`, `type` (leave/wfh), `status` |
| `work_schedules` (later) | start/end per weekday, shift, date range (Ramadan, Friday) |
| `check_in_logs` | retention (delete after 90 days) |

---

## 5. Edge cases

Severity: **H** = fix now, **M** = soon, **L** = later.

### Time and calendar

| # | Scenario | What happened | Sev | Fix |
|---|---|---|---|---|
| E1 | Laptop **left switched on** in the office | Marked present next morning while the person is at home | **H** | Activity check |
| E2 | Laptop on in the office on a **weekend or holiday** | Marked present, no working-day check | **H** | Working days + `holidays` table |
| E3 | Connects to office Wi-Fi at 11:50 PM | Attendance created for that day | M | Window close |
| E4 | Laptop timezone or clock is wrong | Agent uses the wrong date | M | Server clock decides (M2) |
| E5 | Ramadan or seasonal timings | One global setting | M | `work_schedules` with date ranges |
| E6 | Different timing on Friday or Saturday | One timing | M | Per-weekday schedule |
| E7 | Night shift or part-time staff | Not supported | L | Per-employee shift |
| E8 | No "absent" record | Absent means no row; reports must work it out | M | Daily job or calculate in reports |

### Agent and network

| # | Scenario | What happened | Sev | Fix |
|---|---|---|---|---|
| E9 | Connected before the window opens | Never marked | **H** | Timed trigger (M1) |
| E10 | Server down at start time | Agent gives up after a few tries; later time is recorded as late | M | Offline queue |
| E11 | Location permission off | Error only in the laptop's local log | **H** | Report agent errors to the server |
| E12 | Windows language is not English | `netsh` labels do not match | M | Use the WLAN API, or document "English only" |
| E13 | One SSID, many BSSIDs (2.4/5 GHz, mesh, repeater) | Each BSSID must be added by hand | **H** | SSID-only or BSSID-prefix matching, "Add this network" button in Logs |
| E14 | Router replaced or reset (new BSSID) | **Everyone's** attendance stops | M | As E13, plus a "new BSSID seen" alert |
| E15 | Agent update | Each laptop must be reinstalled | M | Self-update with hash check |
| E16 | One device record used on several laptops | A new enrollment breaks the earlier laptop's token | M | One laptop = one device record |
| E17 | Task runs only while logged in | Does not run when logged off (fine) | L | Document it |
| E18 | Antivirus blocks the agent | Attendance stops silently | M | Code signing + a "silent devices" list |

### Security and cheating

| # | Scenario | What happened | Sev | Fix |
|---|---|---|---|---|
| E19 | Hotspot at home with the **same SSID and BSSID** | Attendance can be faked | M | Public IP check, hardware binding |
| E20 | `ATTENDANCE_CHECK_PUBLIC_IP` is **false** | No IP check | M | Fix E21 and E22 before enabling |
| E21 | Laptop connects over **IPv6** | Saved office IP is IPv4, so everyone is rejected | **H** (once the IP check is on) | Support several IPs / CIDR / IPv6 prefix |
| E22 | Hosting proxy hides the real IP | IP never matches | M | Set trusted proxies. **First compare the IP column in Logs** with the office IP |
| E23 | Office IP is dynamic | One day everyone is rejected | M | Static IP, or only warn |
| E24 | Device token copied | Anyone with it on office Wi-Fi can check in | L | Hardware binding, token rotation |
| E25 | Someone else turns on an absent colleague's laptop | Same as E1 | **H** | As E1 |

### Server and data

| # | Scenario | What happened | Sev | Fix |
|---|---|---|---|---|
| E26 | Many requests with bad tokens | **Each created a log row** (B1) | **H** | Throttle first, then log |
| E27 | `check_in_logs` keeps growing | Thousands of rows a month | M | Retention job |
| E28 | Wi-Fi or power outage, person was in the office | No way to enter attendance by hand | **H** | Manual add/edit with audit trail |
| E29 | Attendance deleted or database cleared | Agent did not send it again that day (confirmed) | M | Fixed, see the top of this document |
| E30 | Leave, work from home, public holiday | Shows as absent | M | `leaves` table, holidays |
| E31 | One employee, two laptops | First one wins | L | Fine, document it |
| E32 | Two requests at the same moment | Handled by a unique constraint | OK | Already correct |

---

## 6. Bugs and risks found in the code

| # | Where | Problem | Effect |
|---|---|---|---|
| B1 | [AuthenticateDevice.php](../app/Http/Middleware/AuthenticateDevice.php) + [routes/api.php](../routes/api.php) | Auth ran **before** the throttle and logged every bad token | Anyone could fill `check_in_logs` |
| B2 | [CheckInController.php](../app/Http/Controllers/Api/CheckInController.php) | No time window, no working-day check | E1, E2, E3 |
| B3 | `attendances.check_out_at` | Never set | No check-out |
| B4 | [checkin.ps1](../agent/windows/checkin.ps1) | Trusts the laptop's date | E4 |
| B5 | [checkin.ps1](../agent/windows/checkin.ps1) | Errors only in the local log | Admin cannot see why attendance is missing |
| B6 | `bootstrap/app.php` | No trusted proxies | E22 |
| B7 | `.env` config | One set of office hours for everyone | E5, E6, E7 |
| B8 | Admin panel | No manual add or edit | E28 |

---

## 7. Order of improvements

### P0: first (small and important)

1. Throttle before auth and limit bad-token logging (B1).
2. Server-side check-in window.
3. Working days and holidays (E2).
4. Timed trigger in the agent (M1).
5. Manual attendance with audit (E28).
6. Verify the agent's local state with the server (E29).

### P1: next

7. Activity check (E1) and agent errors on the server (E11), with a "silent devices" list.
8. Check-out heartbeat (4.4, option 1).
9. SSID-only / BSSID-prefix matching and "Add this network" (E13).
10. Dashboard "who has not arrived yet", monthly CSV export.
11. Leaves and work from home.

### P2: when needed

12. Work schedules (Ramadan, Friday, shifts).
13. Agent self-update, code signing.
14. Several branches (assign networks and employees to a branch).
15. IP check (several IPs / IPv6), hardware binding.

---

## 8. Test checklist

| Test | Expected |
|---|---|
| Connect before the window opens and wait | Marked within 10 minutes of opening |
| Connect shortly before start time | On time |
| Connect within the grace period | On time |
| Connect after the grace period | Late |
| Reconnect after being marked | No second attendance |
| Connect after the window closes | "Outside office hours" in Logs |
| Connect on Sunday or a holiday | No attendance |
| Laptop clock one hour ahead | Server time decides |
| Server down, then back | Attendance recorded afterwards |
| Location permission off | Admin sees the error |
| 1000 requests with bad tokens | Throttled, log does not fill up |
| Second BSSID (5 GHz) | Matches (after the E13 fix) |
| Locked laptop left in the office | **No** attendance |

---

## 9. Open decisions

1. Which holidays is the office closed, and who maintains the list?
2. Should leave and work-from-home be recorded?
3. Should the public IP check be turned on (read E19 to E23 first)?
