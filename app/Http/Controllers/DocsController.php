<?php

namespace App\Http\Controllers;

use App\Http\Resources\OwnDeviceResource;
use App\Models\Attendance;
use App\Services\DeviceService;
use App\Support\AdminContact;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocsController extends Controller
{
    public function __construct(private readonly DeviceService $devices) {}

    /**
     * Render the public + authenticated setup & onboarding documentation page.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Docs', [
            'appUrl' => rtrim((string) config('app.url'), '/'),
            'officeHours' => Attendance::officeHoursLabel(),
            'graceMinutes' => (int) config('attendance.grace_minutes', 15),
            'enrollTtlMinutes' => (int) config('attendance.enroll_ttl_minutes', 15),
            'isAuthenticated' => $user !== null,
            'isAdmin' => $user?->isAdmin() ?? false,
            'devices' => OwnDeviceResource::collection($this->devices->getOwnListings($user))->resolve(),
            'adminContact' => AdminContact::resolve(),
        ]);
    }
}
