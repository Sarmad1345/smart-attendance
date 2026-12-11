<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckInLog;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentErrorController extends Controller
{
    /** The laptop script could not do its job (e.g. Windows Location is off) and tells us why. */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $error = $request->validate(['error' => ['required', 'string', 'max:500']])['error'];

        // The script retries every few minutes: log the same problem once an hour, not every time.
        $isNews = $device->agent_error !== $error || $device->agent_error_at?->lt(now()->subHour());

        if ($isNews) {
            $device->forceFill(['agent_error' => $error, 'agent_error_at' => now()])->save();

            CheckInLog::record([
                'user_id' => $device->user_id,
                'device_id' => $device->id,
                'ip_address' => $request->ip(),
                'status' => 200,
                'result' => CheckInLog::AGENT_ERROR,
                'message' => mb_substr($error, 0, 255),
            ]);
        }

        return response()->json(['received' => true]);
    }
}
