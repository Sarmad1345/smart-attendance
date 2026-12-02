<#
.SYNOPSIS
    Runs the Smart Attendance check-in task now and shows the latest log lines.

.PARAMETER LogOnly
    Only show the log, do not run the task.
#>
param([switch]$LogOnly)

$TaskName = 'SmartAttendance Check-in'
$Log      = Join-Path $env:LOCALAPPDATA 'SmartAttendance\checkin.log'

if (-not (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue)) {
    Write-Host 'Agent is not installed. Run .\install.ps1 first.' -ForegroundColor Yellow
    exit 1
}

if (-not $LogOnly) {
    Write-Host 'Running check-in task...'
    Start-ScheduledTask -TaskName $TaskName
    Start-Sleep -Seconds 10
}

Write-Host "`nLatest log lines ($Log):"
if (Test-Path $Log) { Get-Content $Log -Tail 5 } else { Write-Host '(no log yet)' }
