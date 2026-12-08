<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CheckInLog;
use App\Models\Device;
use App\Models\OfficeNetwork;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckInController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validator = Validator::make($request->all(), [
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'string', 'max:17'],
        ]);

        if ($validator->fails()) {
            $this->log($device, $request, 422, CheckInLog::VALIDATION_ERROR, $validator->errors()->first());

            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        $normalizedBssid = OfficeNetwork::normalizeBssid($data['bssid']);

        $network = OfficeNetwork::active()
            ->office()
            ->where('ssid', $data['ssid'])
            ->where('bssid', $normalizedBssid)
            ->first();

        if (! $network) {
            $isHome = OfficeNetwork::active()
                ->home()
                ->forUser($device->user_id)
                ->where('ssid', $data['ssid'])
                ->where('bssid', $normalizedBssid)
                ->exists();

            if ($isHome) {
                $this->log($device, $request, 403, CheckInLog::HOME_NETWORK, 'Connected to home Wi-Fi; check-in skipped.');

                return response()->json([
                    'message' => 'Connected to home Wi-Fi; check-in skipped.',
                    'result' => CheckInLog::HOME_NETWORK,
                ], 403);
            }

            $this->log($device, $request, 403, CheckInLog::NOT_OFFICE_NETWORK, 'Not connected to an office network.');

            return response()->json(['message' => 'Not connected to an office network.'], 403);
        }

        if (config('attendance.check_public_ip') && $network->public_ip && $network->public_ip !== $request->ip()) {
            $this->log($device, $request, 403, CheckInLog::WRONG_IP, 'Request did not come from the office network.');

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

        $this->log(
            $device,
            $request,
            $created ? 201 : 200,
            $created ? CheckInLog::SUCCESS : CheckInLog::ALREADY,
            $created ? 'Checked in.' : 'Already checked in today.',
        );

        return response()->json([
            'message' => $created ? 'Checked in.' : 'Already checked in today.',
            'employee' => $device->user->name,
            'date' => $attendance->date->toDateString(),
            'check_in_at' => $attendance->check_in_at->timezone(config('attendance.timezone'))->toDateTimeString(),
            'late_minutes' => $attendance->late_minutes,
        ], $created ? 201 : 200);
    }

    /** Record one attempt so the admin can see it on the Logs page. */
    private function log(Device $device, Request $request, int $status, string $result, ?string $message): void
    {
        CheckInLog::record([
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'ssid' => Str::limit((string) $request->input('ssid'), 64, ''),
            'bssid' => Str::limit((string) $request->input('bssid'), 64, ''),
            'ip_address' => $request->ip(),
            'status' => $status,
            'result' => $result,
            'message' => $message,
        ]);
    }
}
