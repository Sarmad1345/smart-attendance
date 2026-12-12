<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Support\AdminContact;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            'officeHours' => Attendance::officeHoursLabel(),
            'graceMinutes' => (int) config('attendance.grace_minutes', 15),
            'enrollTtlMinutes' => (int) config('attendance.enroll_ttl_minutes', 15),
            'adminContact' => AdminContact::resolve(),
        ]);
    }
}
