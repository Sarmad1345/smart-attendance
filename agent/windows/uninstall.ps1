<#
.SYNOPSIS
    Removes the Smart Attendance check-in agent for the current Windows user.
#>
$ErrorActionPreference = 'Stop'

$TaskName = 'SmartAttendance Check-in'
$AppDir   = Join-Path $env:LOCALAPPDATA 'SmartAttendance'

foreach ($name in $TaskName, 'SmartAttendance Verify') {
    if (Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue) {
        Unregister-ScheduledTask -TaskName $name -Confirm:$false
        Write-Host "Removed task '$name'."
    }
}

if (Test-Path $AppDir) {
    Remove-Item -Path $AppDir -Recurse -Force
    Write-Host "Removed $AppDir."
}

Write-Host 'Smart Attendance agent uninstalled.'
