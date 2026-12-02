# Smart Attendance – Windows check-in agent

Small PowerShell agent that checks an employee in automatically when their laptop
connects to the office Wi-Fi.

```
Laptop connects to Wi-Fi / user logs on
  -> Task Scheduler starts checkin.ps1
  -> script reads SSID + BSSID (netsh wlan show interfaces)
  -> POST /api/attendance/check-in  (Authorization: Bearer <device token>)
  -> server checks token + office Wi-Fi (+ public IP in production)
  -> attendance saved (first check-in of the day)
```

## Files

| File | What it does |
|---|---|
| `install.ps1` | Asks for the server URL and token, installs the script and the scheduled task, runs a first check-in. |
| `status.ps1` | Runs the check-in now and shows the latest log lines. |
| `uninstall.ps1` | Removes the task and all files. |
| `checkin.ps1` | The check-in itself (started by the task). |

Everything is installed per user in `%LOCALAPPDATA%\SmartAttendance` (no admin rights needed).

## Setting up a laptop

1. Admin panel → **Devices** → **Register device** → copy the token.
2. On the employee's laptop, signed in as that employee, open **Windows PowerShell** in this folder.
3. Run:

   ```powershell
   Set-ExecutionPolicy -Scope Process Bypass -Force
   .\install.ps1
   ```

   It asks for the **server URL** and the **device token**. Paste them and press Enter.
   The first line only allows scripts in this PowerShell window; nothing changes permanently.

4. Check it any time:

   ```powershell
   .\status.ps1
   ```

**Local testing** (server in WSL on the same laptop, test token from the seeder):

```powershell
cd \\wsl.localhost\Ubuntu\home\sarmadflutterdev\projects\smart-attendance\agent\windows
Set-ExecutionPolicy -Scope Process Bypass -Force
.\install.ps1 -Local
```

**Uninstall:** `.\uninstall.ps1`

## Requirements and notes

- **Location permission (Windows 11):** *Settings → Privacy & security → Location → Let desktop apps access your location* must be on.
- **English Windows:** the script parses English `netsh` labels.
- **HTTPS in production:** the token is a password for that laptop; never use plain `http://` outside localhost.
- **Turn on the IP check in production:** `ATTENDANCE_CHECK_PUBLIC_IP=true` in the server `.env`.

## Log messages

| Log message | Meaning |
|---|---|
| `Checked in.` / `Already checked in today` | All good. |
| `Not an office network` | Wi-Fi SSID/BSSID not in **Office Wi-Fi** list (or wrong public IP). |
| `Device token rejected` | Token wrong, device disabled, or token regenerated. Run `.\install.ps1` again with the new token. |
| `Server not reachable yet` | No internet yet or server down; retried automatically. |
