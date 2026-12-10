<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentNetworkController extends Controller
{
    /**
     * Return active office networks and this employee's registered Home Wi-Fi networks
     * so the Windows laptop agent can skip Home/non-office networks locally.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $office = OfficeNetwork::active()
            ->office()
            ->orderBy('name')
            ->get(['name', 'type', 'ssid', 'bssid'])
            ->map(fn (OfficeNetwork $network) => [
                'name' => $network->name,
                'type' => $network->type->value,
                'ssid' => $network->ssid,
                'bssid' => $network->bssid,
            ]);

        $home = OfficeNetwork::active()
            ->home()
            ->forUser($device->user_id)
            ->orderBy('name')
            ->get(['name', 'ssid', 'bssid'])
            ->map(fn (OfficeNetwork $network) => [
                'name' => $network->name,
                'ssid' => $network->ssid,
                'bssid' => $network->bssid,
            ]);

        return response()->json([
            'office' => $office,
            'home' => $home,
            'synced_at' => now()->toIso8601String(),
            'checked_in_today' => Attendance::where('user_id', $device->user_id)
                ->whereDate('date', now(config('attendance.timezone'))->toDateString())
                ->exists(),
        ]);
    }
}
