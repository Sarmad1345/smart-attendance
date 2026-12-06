<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrollController extends Controller
{
    /**
     * Serve the PowerShell bootstrapper for `irm .../enroll/{code} | iex`.
     * Does not consume the code or return a device token.
     */
    public function script(string $code): Response
    {
        $enrollment = DeviceEnrollment::where('code', $code)->first();

        if (! $enrollment || ! $enrollment->isUsable()) {
            return $this->plainText(
                "Write-Host 'This install link is invalid or has expired. Ask your admin for a new one.' -ForegroundColor Red\n"
            );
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

        return $this->plainText(strtr($template, [
            '{BASE}' => $base,
            '{CODE}' => $safeCode,
        ]));
    }

    /**
     * Exchange a single-use enrollment code for a freshly rotated device token.
     */
    public function exchange(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        return DB::transaction(function () use ($data) {
            $enrollment = DeviceEnrollment::with('device')
                ->where('code', $data['code'])
                ->lockForUpdate()
                ->first();

            if (! $enrollment || ! $enrollment->isUsable()) {
                return response()->json([
                    'message' => 'Enrollment code is invalid or expired.',
                ], 410);
            }

            if (! $enrollment->device || ! $enrollment->device->is_active) {
                return response()->json([
                    'message' => 'This device is disabled. Ask your admin.',
                ], 403);
            }

            $plain = Str::random(48);
            $enrollment->device->token_hash = Device::hashToken($plain);
            $enrollment->device->save();

            $enrollment->consumed_at = now();
            $enrollment->save();

            return response()->json([
                'server_url' => rtrim((string) config('app.url'), '/'),
                'token' => $plain,
            ]);
        });
    }

    public function installScript(): Response
    {
        return $this->serveAgentScript('install.ps1');
    }

    public function checkinScript(): Response
    {
        return $this->serveAgentScript('checkin.ps1');
    }

    private function serveAgentScript(string $filename): Response
    {
        $path = base_path("agent/windows/{$filename}");
        abort_unless(is_file($path), 404);

        return $this->plainText((string) file_get_contents($path));
    }

    private function plainText(string $content): Response
    {
        return response($content, 200)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
