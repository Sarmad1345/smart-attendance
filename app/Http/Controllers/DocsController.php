<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Device;
use App\Support\AdminContact;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocsController extends Controller
{
    /**
     * Render the public + authenticated setup & onboarding documentation page.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tz = config('attendance.timezone');

        $devices = $user
            ? $user->devices()
                ->latest()
                ->get()
                ->map(fn (Device $device) => [
                    'id' => $device->id,
                    'name' => $device->name,
                    'is_active' => $device->is_active,
                    'last_seen' => $device->last_seen_at?->timezone($tz)->format('d M Y, h:i A'),
                ])
            : collect();

        return Inertia::render('Docs', [
            'appUrl' => rtrim((string) config('app.url'), '/'),
            'officeHours' => Attendance::officeHoursLabel(),
            'graceMinutes' => (int) config('attendance.grace_minutes', 15),
            'enrollTtlMinutes' => (int) config('attendance.enroll_ttl_minutes', 15),
            'isAuthenticated' => $user !== null,
            'isAdmin' => $user?->isAdmin() ?? false,
            'devices' => $devices,
            'adminContact' => AdminContact::resolve(),
        ]);
    }
}
