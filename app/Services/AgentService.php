<?php

namespace App\Services;

use App\Http\Resources\Api\AgentNetworkCollection;
use App\Models\Attendance;
use App\Models\CheckInLog;
use App\Models\Device;
use App\Models\OfficeNetwork;

class AgentService
{
    /**
     * Active office networks and this employee's Home networks,
     * so the laptop can skip Home and unknown Wi-Fi without calling us.
     *
     * @return array<string, mixed>
     */
    public function getNetworks(Device $device): array
    {
        $office = OfficeNetwork::active()->office()->orderBy('name')->get();
        $home = OfficeNetwork::active()->home()->forUser($device->user_id)->orderBy('name')->get();

        return [
            'office' => new AgentNetworkCollection($office),
            'home' => new AgentNetworkCollection($home),
            'synced_at' => now()->toIso8601String(),
            'checked_in_today' => Attendance::todayFor($device->user_id)->exists(),
        ];
    }

    /** The laptop script could not do its job (e.g. Windows Location is off) and tells us why. */
    public function reportError(array $data, Device $device, ?string $ip): void
    {
        $error = $data['error'];

        // The script retries every few minutes: log the same problem once an hour, not every time.
        $isNews = $device->agent_error !== $error || $device->agent_error_at?->lt(now()->subHour());

        if (! $isNews) {
            return;
        }

        $device->forceFill(['agent_error' => $error, 'agent_error_at' => now()])->save();

        CheckInLog::record([
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'ip_address' => $ip,
            'status' => 200,
            'result' => CheckInLog::AGENT_ERROR,
            'message' => mb_substr($error, 0, 255),
        ]);
    }
}
