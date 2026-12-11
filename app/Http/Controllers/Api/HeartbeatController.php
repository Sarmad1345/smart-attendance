<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeartbeatController extends Controller
{
    /**
     * "I am still in the office", sent by the laptop every few minutes after check-in.
     * The last one of the day is the check-out time. Not written to the check-in log.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $data = $request->validate([
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'string', 'max:17'],
        ]);

        $network = OfficeNetwork::active()
            ->office()
            ->where('ssid', $data['ssid'])
            ->where('bssid', OfficeNetwork::normalizeBssid($data['bssid']))
            ->first();

        $wrongIp = config('attendance.check_public_ip') && $network?->public_ip && $network->public_ip !== $request->ip();

        if (! $network || $wrongIp) {
            return response()->json(['message' => 'Not connected to an office network.'], 403);
        }

        $device->forceFill(['last_seen_at' => now(), 'agent_error' => null, 'agent_error_at' => null])->save();

        $attendance = Attendance::where('user_id', $device->user_id)
            ->whereDate('date', now(config('attendance.timezone'))->toDateString())
            ->first();

        // A time the admin entered by hand is never overwritten.
        if ($attendance && $attendance->source !== 'manual') {
            $attendance->update(['check_out_at' => now()]);
        }

        return response()->json(['checked_in_today' => (bool) $attendance]);
    }
}
