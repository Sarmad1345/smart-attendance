<#
.SYNOPSIS
    Installs the Smart Attendance check-in agent for the current Windows user.

.DESCRIPTION
    - Copies checkin.ps1 to %LOCALAPPDATA%\SmartAttendance
    - Saves the server URL and this laptop's device token in config.json
    - Registers the "SmartAttendance Check-in" scheduled task, which runs when
      the laptop connects to Wi-Fi and when the user logs on.
    No administrator rights needed. Run it again to change the URL or token.

.EXAMPLE
    .\install.ps1
    Asks for the server URL and the device token.

.EXAMPLE
    .\install.ps1 -Local
    Local testing: server at http://localhost:8000 (WSL), test token read from the project in WSL.

.EXAMPLE
    .\install.ps1 -ServerUrl https://attendance.example.com -Token <device-token>
#>
param(
    [string]$ServerUrl,
    [string]$Token,
    [switch]$Local,
    [switch]$NoRun
)

$ErrorActionPreference = 'Stop'

$TaskName = 'SmartAttendance Check-in'
$AppDir   = Join-Path $env:LOCALAPPDATA 'SmartAttendance'
$Script   = Join-Path $AppDir 'checkin.ps1'
$Config   = Join-Path $AppDir 'config.json'

# 0. Server URL and token: from parameters, -Local, or asked
if ($Local) {
    if (-not $ServerUrl) { $ServerUrl = 'http://localhost:8000' }
    if (-not $Token) {
        try {
            $Token = (wsl -e bash -lc 'cat ~/projects/smart-attendance/storage/app/private/test-device-token.txt' 2>$null | Out-String).Trim()
        } catch { $Token = '' }
        if ($Token) { Write-Host 'Using the test device token from the WSL project.' }
    }
}
while (-not $ServerUrl) { $ServerUrl = (Read-Host 'Server URL (e.g. https://attendance.example.com)').Trim() }
while (-not $Token)     { $Token     = (Read-Host 'Device token (from Admin > Devices)').Trim() }

$ServerUrl = $ServerUrl.TrimEnd('/')
if ($ServerUrl -notmatch '^https?://') { throw 'ServerUrl must start with http:// or https://' }
if ($ServerUrl -match '^http://' -and $ServerUrl -notmatch '^http://(localhost|127\.0\.0\.1)(:|$)') {
    Write-Warning 'The server URL is not HTTPS, so the device token is sent unencrypted. Use https:// in production.'
}

# 1. Files
New-Item -ItemType Directory -Path $AppDir -Force | Out-Null
Copy-Item -Path (Join-Path $PSScriptRoot 'checkin.ps1') -Destination $Script -Force
@{ serverUrl = $ServerUrl; token = $Token } | ConvertTo-Json | Set-Content -Path $Config -Encoding UTF8
Remove-Item -Path (Join-Path $AppDir 'last-checkin.txt') -ErrorAction SilentlyContinue

$user = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name

# Only this user (and SYSTEM/admins) may read the token.
icacls $AppDir /inheritance:r /grant:r "${user}:(OI)(CI)F" '*S-1-5-18:(OI)(CI)F' '*S-1-5-32-544:(OI)(CI)F' | Out-Null

# Pre-sync allowed Office / Backup / Home Wi-Fi lists so Home Wi-Fi skips locally right away.
try {
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    $netResp = Invoke-RestMethod -Uri "$ServerUrl/api/agent/networks" -Method Get `
        -Headers @{ Authorization = "Bearer $Token"; Accept = 'application/json' } -TimeoutSec 15
    @{
        office   = @($netResp.office)
        home     = @($netResp.home)
        cachedAt = (Get-Date).ToString('o')
    } | ConvertTo-Json -Depth 4 | Set-Content -Path (Join-Path $AppDir 'networks.json') -Encoding UTF8
} catch {
    # checkin.ps1 will sync on the next reachable run.
}

# 2. Scheduled task
$taskArgs = "--headless powershell.exe -NoProfile -NonInteractive -ExecutionPolicy Bypass -WindowStyle Hidden -File &quot;$Script&quot;"

function New-EventTriggerXml([string]$Log, [int]$EventId) {
    $query = "<QueryList><Query Id=`"0`" Path=`"$Log`"><Select Path=`"$Log`">*[System[(EventID=$EventId)]]</Select></Query></QueryList>"
    $escaped = [System.Security.SecurityElement]::Escape($query)
    return "<EventTrigger><Enabled>true</Enabled><Subscription>$escaped</Subscription><Delay>PT10S</Delay></EventTrigger>"
}

$taskXml = @"
<?xml version="1.0" encoding="UTF-16"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <RegistrationInfo>
    <Description>Checks in to Smart Attendance when this laptop connects to the office Wi-Fi.</Description>
  </RegistrationInfo>
  <Triggers>
    <TimeTrigger><Repetition><Interval>PT10M</Interval></Repetition><StartBoundary>2026-01-01T00:00:00</StartBoundary><Enabled>true</Enabled></TimeTrigger>
    <LogonTrigger><Enabled>true</Enabled><UserId>$user</UserId><Delay>PT30S</Delay></LogonTrigger>
    $(New-EventTriggerXml 'Microsoft-Windows-WLAN-AutoConfig/Operational' 8001)
    $(New-EventTriggerXml 'Microsoft-Windows-NetworkProfile/Operational' 10000)
  </Triggers>
  <Principals>
    <Principal id="Author"><UserId>$user</UserId><LogonType>InteractiveToken</LogonType><RunLevel>LeastPrivilege</RunLevel></Principal>
  </Principals>
  <Settings>
    <MultipleInstancesPolicy>IgnoreNew</MultipleInstancesPolicy>
    <DisallowStartIfOnBatteries>false</DisallowStartIfOnBatteries>
    <StopIfGoingOnBatteries>false</StopIfGoingOnBatteries>
    <StartWhenAvailable>true</StartWhenAvailable>
    <RunOnlyIfNetworkAvailable>false</RunOnlyIfNetworkAvailable>
    <ExecutionTimeLimit>PT5M</ExecutionTimeLimit>
    <Enabled>true</Enabled>
    <Hidden>false</Hidden>
  </Settings>
  <Actions Context="Author">
    <Exec>
      <Command>conhost.exe</Command>
      <Arguments>$taskArgs</Arguments>
    </Exec>
  </Actions>
</Task>
"@

Register-ScheduledTask -TaskName $TaskName -Xml $taskXml -Force | Out-Null
Write-Host "Installed. Task '$TaskName' runs on Wi-Fi connect and at logon for $user."
Write-Host "Log file: $(Join-Path $AppDir 'checkin.log')"

# 3. Check Windows Location permission (needed by Windows 11 to read Wi-Fi SSID/BSSID)
function Test-WifiLocationPermission {
    $out = netsh wlan show interfaces 2>&1 | Out-String
    if ($out -match 'location permission') { return $false }

    foreach ($regPath in @(
        'HKCU:\Software\Microsoft\Windows\CurrentVersion\CapabilityAccessManager\ConsentStore\location',
        'HKCU:\Software\Microsoft\Windows\CurrentVersion\CapabilityAccessManager\ConsentStore\location\NonPackaged'
    )) {
        try {
            $val = (Get-ItemProperty -Path $regPath -Name 'Value' -ErrorAction Stop).Value
            if ($val -eq 'Deny') { return $false }
        } catch { }
    }
    return $true
}

if (-not (Test-WifiLocationPermission)) {
    Write-Host ''
    Write-Host 'Windows Location permission is currently OFF.' -ForegroundColor Yellow
    Write-Host 'Smart Attendance does NOT track your GPS location -- Windows only requires Location access so the agent can read your office Wi-Fi SSID and BSSID.' -ForegroundColor Gray

    if (-not $NoRun -and [Environment]::UserInteractive) {
        $choice = (Read-Host 'Open Windows Location Settings now so you can turn it on? [Y/n]').Trim()
        if ($choice -eq '' -or $choice -match '^[Yy]') {
            try {
                Start-Process 'ms-settings:privacy-location'
                Read-Host 'Turn ON "Location services" and "Let desktop apps access your location", then press Enter to continue' | Out-Null
            } catch {
                Write-Host 'Please open Settings > Privacy & security > Location and turn on "Let desktop apps access your location".' -ForegroundColor Yellow
            }
        }
    } else {
        Write-Host 'Enable Settings > Privacy & security > Location > "Let desktop apps access your location".' -ForegroundColor Yellow
    }

    if (Test-WifiLocationPermission) {
        Write-Host 'Location permission: OK' -ForegroundColor Green
    } else {
        Write-Host 'Location permission still appears OFF; check-in will wait until you turn it on.' -ForegroundColor Yellow
    }
} else {
    Write-Host 'Location permission: OK' -ForegroundColor Green
}

# 4. First check-in right away
if (-not $NoRun) {
    Write-Host 'Running a first check-in now...'
    & powershell.exe -NoProfile -ExecutionPolicy Bypass -File $Script
}
Write-Host "`nCheck any time with: .\status.ps1"
