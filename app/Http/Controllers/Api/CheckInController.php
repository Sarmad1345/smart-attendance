<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'string', 'max:17'],
        ]);

        /** @var Device $device */
        $device = $request->attributes->get('device');

        $network = OfficeNetwork::active()
            ->where('ssid', $data['ssid'])
            ->where('bssid', OfficeNetwork::normalizeBssid($data['bssid']))
            ->first();

        if (! $network) {
            return response()->json(['message' => 'Not connected to an office network.'], 403);
        }

        if (config('attendance.check_public_ip') && $network->public_ip && $network->public_ip !== $request->ip()) {
            return response()->json(['message' => 'Request did not come from the office network.'], 403);
        }

        $device->forceFill(['last_seen_at' => now()])->save();

        // One row per employee per day; later calls the same day just return the existing check-in.
        $today = now(config('attendance.timezone'))->toDateString();
        $findToday = fn () => Attendance::where('user_id', $device->user_id)->whereDate('date', $today)->first();

        $attendance = $findToday();
        $created = false;

        if (! $attendance) {
            try {
                $now = now();
                $attendance = Attendance::create([
                    'user_id' => $device->user_id,
                    'date' => $today,
                    'device_id' => $device->id,
                    'office_network_id' => $network->id,
                    'check_in_at' => $now,
                    'late_minutes' => Attendance::lateMinutesFor($now),
                    'ip_address' => $request->ip(),
                ]);
                $created = true;
            } catch (UniqueConstraintViolationException) {
                // Two requests at the same moment: the other one already created today's row.
                $attendance = $findToday();
            }
        }

        return response()->json([
            'message' => $created ? 'Checked in.' : 'Already checked in today.',
            'employee' => $device->user->name,
            'date' => $attendance->date->toDateString(),
            'check_in_at' => $attendance->check_in_at->timezone(config('attendance.timezone'))->toDateTimeString(),
            'late_minutes' => $attendance->late_minutes,
        ], $created ? 201 : 200);
    }
}
