<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrollService
{
    /**
     * The PowerShell bootstrapper for `irm .../enroll/{code} | iex`.
     * Does not consume the code or return a device token.
     */
    public function getBootstrapScript(string $code): string
    {
        $enrollment = DeviceEnrollment::where('code', $code)->first();

        if (! $enrollment || ! $enrollment->isUsable()) {
            return "Write-Host 'This install link is invalid or has expired. Ask your admin for a new one.' -ForegroundColor Red\n";
        }

        $base = str_replace("'", "''", rtrim((string) config('app.url'), '/'));
        $safeCode = str_replace("'", "''", $enrollment->code);

        $template = <<<'PS'
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$base = '{BASE}'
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

PS;

        return strtr($template, ['{BASE}' => $base, '{CODE}' => $safeCode]);
    }

    /**
     * Swap a single-use enrollment code for a freshly rotated device token.
     *
     * @return array{0: array<string, string>, 1: int} response body and status
     */
    public function exchangeCode(string $code): array
    {
        return DB::transaction(function () use ($code) {
            $enrollment = DeviceEnrollment::with('device')
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if (! $enrollment || ! $enrollment->isUsable()) {
                return [['message' => 'Enrollment code is invalid or expired.'], 410];
            }

            if (! $enrollment->device || ! $enrollment->device->is_active) {
                return [['message' => 'This device is disabled. Ask your admin.'], 403];
            }

            $plain = Str::random(48);
            $enrollment->device->token_hash = Device::hashToken($plain);
            $enrollment->device->save();

            $enrollment->consumed_at = now();
            $enrollment->save();

            return [['server_url' => rtrim((string) config('app.url'), '/'), 'token' => $plain], 200];
        });
    }

    /** The agent script file served to laptops; null if it is missing. */
    public function getAgentScript(string $filename): ?string
    {
        $path = base_path("agent/windows/{$filename}");

        return is_file($path) ? (string) file_get_contents($path) : null;
    }
}
