<#
.SYNOPSIS
    Removes the Smart Attendance check-in agent for the current Windows user.
#>
$ErrorActionPreference = 'Stop'

$TaskName = 'SmartAttendance Check-in'
$AppDir   = Join-Path $env:LOCALAPPDATA 'SmartAttendance'

if (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue) {
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
    Write-Host "Removed task '$TaskName'."
}

if (Test-Path $AppDir) {
    Remove-Item -Path $AppDir -Recurse -Force
    Write-Host "Removed $AppDir."
}

Write-Host 'Smart Attendance agent uninstalled.'
