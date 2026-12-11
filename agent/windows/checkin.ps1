<#
.SYNOPSIS
    Smart Attendance check-in agent for Windows laptops.

.DESCRIPTION
    Reads the Wi-Fi the laptop is connected to (SSID + BSSID) and verifies it
    against the synced office/home network cache before calling the server:
    - Registered Home Wi-Fi (or non-office Wi-Fi when cache is available) exits
      locally without calling the check-in endpoint.
    - Primary Office, 2nd Office, and Backup Wi-Fi proceed to check in.

    Normally started by the "SmartAttendance Check-in" scheduled task (see install.ps1)
    when the laptop connects to a network or the user logs on.

    Config:   %LOCALAPPDATA%\SmartAttendance\config.json   { "serverUrl": "...", "token": "..." }
    Networks: %LOCALAPPDATA%\SmartAttendance\networks.json { "office": [...], "home": [...], "cachedAt": "..." }
    Log:      %LOCALAPPDATA%\SmartAttendance\checkin.log

.PARAMETER ConfigPath
    Use a different config file (handy for testing).

.PARAMETER Force
    Refresh network cache and call the server even if this laptop already checked in today.

#>
param(
    [string]$ConfigPath = (Join-Path $env:LOCALAPPDATA 'SmartAttendance\config.json'),
    [switch]$Force
)

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$AppDir       = Split-Path -Parent $ConfigPath
$LogPath      = Join-Path $AppDir 'checkin.log'
$StatePath    = Join-Path $AppDir 'last-checkin.txt'
$NetworksPath = Join-Path $AppDir 'networks.json'
$ReceiptPath  = Join-Path $AppDir 'receipt.txt'   # server-signed original check-in time

$MaxAttempts  = 6    # Wi-Fi/DNS may need a moment right after connecting
$RetrySeconds = 10
$SyncTtlHours = 6
$IdleLimitMinutes = 15     # no keyboard/mouse for this long = nobody is at the laptop

function Write-Log([string]$Message) {
    $line = '{0}  {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Message
    Write-Output $line
    try {
        if (-not (Test-Path $AppDir)) { New-Item -ItemType Directory -Path $AppDir | Out-Null }
        Add-Content -Path $LogPath -Value $line -Encoding UTF8
        # Keep the log small.
        $lines = Get-Content -Path $LogPath -Encoding UTF8
        if ($lines.Count -gt 500) { $lines | Select-Object -Last 300 | Set-Content -Path $LogPath -Encoding UTF8 }
    } catch { }
}

function Get-CurrentWifi {
    # Returns @{ Ssid; Bssid } for the connected Wi-Fi, or $null.
    # Note: netsh output is in the Windows display language; this parser expects English labels.
    $output = netsh wlan show interfaces 2>&1 | Out-String

    if ($output -match 'location permission') {
        throw 'Windows blocked Wi-Fi details. Turn on Settings > Privacy & security > Location > "Let desktop apps access your location".'
    }

    $state = [regex]::Match($output, '(?m)^\s*State\s*:\s*(.+?)\s*$').Groups[1].Value
    if ($state -ne 'connected') { return $null }

    $ssid  = [regex]::Match($output, '(?m)^\s*SSID\s*:\s*(.+?)\s*$').Groups[1].Value
    $bssid = [regex]::Match($output, '(?m)^\s*(?:AP )?BSSID\s*:\s*(.+?)\s*$').Groups[1].Value

    if (-not $ssid -or -not $bssid) { return $null }
    return @{ Ssid = $ssid; Bssid = $bssid.ToLower() }
}

function Get-NetworkCache {
    if (-not (Test-Path $NetworksPath)) { return $null }
    try {
        return Get-Content -Path $NetworksPath -Raw -Encoding UTF8 | ConvertFrom-Json
    } catch {
        return $null
    }
}

function Update-NetworkCache($Config) {
    $uri = $Config.serverUrl.TrimEnd('/') + '/api/agent/networks'
    $headers = @{ Authorization = 'Bearer ' + $Config.token; Accept = 'application/json' }
    try {
        $resp = Invoke-RestMethod -Uri $uri -Method Get -Headers $headers -TimeoutSec 15
        $payload = @{
            office   = @($resp.office)
            home     = @($resp.home)
            cachedAt = (Get-Date).ToString('o')
        }
        $payload | ConvertTo-Json -Depth 4 | Set-Content -Path $NetworksPath -Encoding UTF8
        return $payload
    } catch {
        return $null
    }
}

function Test-NetworkCacheStale($Cache) {
    if ($null -eq $Cache -or -not $Cache.cachedAt) { return $true }
    try {
        $cachedAt = [DateTimeOffset]::Parse([string]$Cache.cachedAt)
        return ((Get-Date) - $cachedAt.LocalDateTime).TotalHours -ge $SyncTtlHours
    } catch {
        return $true
    }
}

function Find-MatchingNetwork($Entries, $Wifi) {
    foreach ($entry in @($Entries)) {
        if ($null -eq $entry -or -not $entry.ssid) { continue }
        if ($entry.ssid -ne $Wifi.Ssid) { continue }
        if ($entry.bssid -and $entry.bssid.ToLower() -ne $Wifi.Bssid) { continue }
        return $entry
    }
    return $null
}

function Get-IdleMinutes {
    # Minutes since the last keyboard or mouse input; 0 if Windows cannot tell.
    try {
        if (-not ('SaIdle' -as [type])) {
            Add-Type -TypeDefinition @'
using System;
using System.Runtime.InteropServices;
public static class SaIdle {
    [StructLayout(LayoutKind.Sequential)] struct Info { public uint size; public uint time; }
    [DllImport("user32.dll")] static extern bool GetLastInputInfo(ref Info info);
    public static double Minutes() {
        Info i = new Info();
        i.size = (uint)Marshal.SizeOf(i);
        if (!GetLastInputInfo(ref i)) return 0;
        return unchecked((uint)Environment.TickCount - i.time) / 60000.0;
    }
}
'@
        }
        return [SaIdle]::Minutes()
    } catch {
        return 0
    }
}

function Send-Heartbeat($Config, $Wifi) {
    # "Still in the office". Returns $true / $false = does the server have today's attendance,
    # or $null if it could not be asked (offline, not office Wi-Fi, older server).
    $uri = $Config.serverUrl.TrimEnd('/') + '/api/attendance/heartbeat'
    $headers = @{ Authorization = 'Bearer ' + $Config.token; Accept = 'application/json' }
    try {
        $resp = Invoke-RestMethod -Uri $uri -Method Post -Headers $headers -Body @{ ssid = $Wifi.Ssid; bssid = $Wifi.Bssid } -TimeoutSec 15
        return [bool]$resp.checked_in_today
    } catch {
        return $null
    }
}

function Send-AgentError($Config, [string]$Message) {
    # So the admin can see why this laptop is not checking in. Best effort only.
    try {
        $uri = $Config.serverUrl.TrimEnd('/') + '/api/agent/error'
        $headers = @{ Authorization = 'Bearer ' + $Config.token; Accept = 'application/json' }
        if ($Message.Length -gt 500) { $Message = $Message.Substring(0, 500) }
        Invoke-RestMethod -Uri $uri -Method Post -Headers $headers -Body @{ error = $Message } -TimeoutSec 15 | Out-Null
    } catch { }
}

function Send-CheckIn($Config, $Wifi) {
    # Returns @{ Status = <int>; Body = <string> }
    $uri = $Config.serverUrl.TrimEnd('/') + '/api/attendance/check-in'
    $headers = @{ Authorization = 'Bearer ' + $Config.token; Accept = 'application/json' }
    $body = @{ ssid = $Wifi.Ssid; bssid = $Wifi.Bssid }
    if (Test-Path $ReceiptPath) { $body.receipt = (Get-Content $ReceiptPath -Raw).Trim() }

    try {
        $response = Invoke-WebRequest -Uri $uri -Method Post -Headers $headers -Body $body -UseBasicParsing -TimeoutSec 20
        return @{ Status = [int]$response.StatusCode; Body = $response.Content }
    } catch [System.Net.WebException] {
        $resp = $_.Exception.Response
        if ($null -eq $resp) { return @{ Status = 0; Body = $_.Exception.Message } } # no network / server down
        $reader = New-Object System.IO.StreamReader($resp.GetResponseStream())
        return @{ Status = [int]$resp.StatusCode; Body = $reader.ReadToEnd() }
    }
}

# ---------------------------------------------------------------------------

try {
    if (-not (Test-Path $ConfigPath)) { throw "Config not found: $ConfigPath (run install.ps1 first)" }
    $config = Get-Content -Path $ConfigPath -Raw -Encoding UTF8 | ConvertFrom-Json
    if (-not $config.serverUrl -or -not $config.token) { throw 'config.json needs "serverUrl" and "token".' }

    $today = Get-Date -Format 'yyyy-MM-dd'
    # A laptop left switched on with nobody there must not check in, or push the check-out later.
    if (-not $Force -and (Get-IdleMinutes) -ge $IdleLimitMinutes) { exit 0 }

    $doneToday = (Test-Path $StatePath) -and ((Get-Content $StatePath -Raw).Trim() -eq $today)
    if ($doneToday -and -not $Force) {
        # Already checked in: just report "still here" (this becomes the check-out time).
        $wifi = Get-CurrentWifi
        if ($null -eq $wifi) { exit 0 }
        $cache = Get-NetworkCache
        if ($null -ne $cache -and $null -eq (Find-MatchingNetwork $cache.office $wifi)) { exit 0 }

        if ((Send-Heartbeat $config $wifi) -ne $false) { exit 0 }
        Write-Log "Today's attendance is missing on the server, sending it again."
    }

    for ($attempt = 1; $attempt -le $MaxAttempts; $attempt++) {
        $wifi = Get-CurrentWifi
        if ($null -eq $wifi) {
            Write-Log "Not connected to Wi-Fi (attempt $attempt/$MaxAttempts)."
        } else {
            $cache = Get-NetworkCache
            if ($Force -or (Test-NetworkCacheStale $cache)) {
                $fresh = Update-NetworkCache $config
                if ($null -ne $fresh) { $cache = $fresh }
            }

            if ($null -ne $cache) {
                $homeMatch = Find-MatchingNetwork $cache.home $wifi
                if ($null -ne $homeMatch) {
                    Write-Log "Home Wi-Fi '$($wifi.Ssid)' ($($wifi.Bssid)) -- skipping check-in."
                    exit 0
                }

                if (@($cache.office).Count -gt 0) {
                    $officeMatch = Find-MatchingNetwork $cache.office $wifi
                    if ($null -eq $officeMatch) {
                        Write-Log "Non-office Wi-Fi '$($wifi.Ssid)' ($($wifi.Bssid)) -- skipping check-in."
                        exit 0
                    }
                }
            }

            $result = Send-CheckIn $config $wifi
            $summary = "Wi-Fi '$($wifi.Ssid)' ($($wifi.Bssid)) -> HTTP $($result.Status) $($result.Body)"

            switch ($result.Status) {
                { $_ -in 200, 201 } {
                    Write-Log "Checked in. $summary"
                    Set-Content -Path $StatePath -Value $today -Encoding UTF8
                    try {
                        $receipt = ($result.Body | ConvertFrom-Json).receipt
                        if ($receipt) { Set-Content -Path $ReceiptPath -Value $receipt -Encoding ASCII }
                    } catch { }
                    exit 0
                }
                401 { Write-Log "Device token rejected. Ask the admin for a new token. $summary"; exit 2 }
                403 {
                    if ($result.Body -match 'outside_hours') {
                        Write-Log "Not office time, no check-in. $summary"
                    } elseif ($result.Body -match 'home_network') {
                        Update-NetworkCache $config | Out-Null
                        Write-Log "Home Wi-Fi detected by server; cached locally and skipped. $summary"
                    } else {
                        Write-Log "Not an office network, no check-in. $summary"
                    }
                    exit 0
                }
                422 { Write-Log "Server rejected the request. $summary"; exit 3 }
                default { Write-Log "Server not reachable yet (attempt $attempt/$MaxAttempts). $summary" }
            }
        }

        if ($attempt -lt $MaxAttempts) { Start-Sleep -Seconds $RetrySeconds }
    }

    Write-Log 'Gave up for now; will try again on the next network connect or logon.'
    exit 1
} catch {
    Write-Log "Error: $($_.Exception.Message)"
    if ($config.serverUrl -and $config.token) { Send-AgentError $config $_.Exception.Message }
    exit 1
}
