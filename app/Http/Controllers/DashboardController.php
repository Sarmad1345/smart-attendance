<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return $request->user()->isAdmin()
            ? $this->admin()
            : $this->employee($request->user());
    }

    private function admin(): Response
    {
        $tz = config('attendance.timezone');
        $today = now($tz)->toDateString();

        $employees = User::where('role', Role::Employee)
            ->with(['attendances' => fn ($q) => $q->whereDate('date', $today)])
            ->orderBy('name')
            ->get();

        $rows = $employees->map(function (User $user) use ($tz) {
            $attendance = $user->attendances->first();

            return [
                'id' => $user->id,
                'name' => $user->name,
                'employee_code' => $user->employee_code,
                'check_in' => $attendance?->check_in_at->timezone($tz)->format('h:i A'),
                'late_minutes' => $attendance?->late_minutes ?? 0,
            ];
        });

        $present = $rows->whereNotNull('check_in');

        return Inertia::render('admin/Dashboard', [
            'today' => now($tz)->format('l, d M Y'),
            'officeHours' => Attendance::officeHoursLabel(),
            'stats' => [
                'employees' => $employees->count(),
                'present' => $present->count(),
                'late' => $present->where('late_minutes', '>', 0)->count(),
                'absent' => $employees->count() - $present->count(),
            ],
            'rows' => $rows->values(),
        ]);
    }

    private function employee(User $user): Response
    {
        $tz = config('attendance.timezone');
        $now = now($tz);

        $month = $user->attendances()
            ->where('date', '>=', $now->copy()->startOfMonth()->toDateString())
            ->where('date', '<', $now->copy()->startOfMonth()->addMonth()->toDateString())
            ->orderByDesc('date')
            ->get();

        $today = $month->first(fn (Attendance $a) => $a->date->toDateString() === $now->toDateString());

        return Inertia::render('employee/Dashboard', [
            'today' => $now->format('l, d M Y'),
            'monthName' => $now->format('F Y'),
            'officeHours' => Attendance::officeHoursLabel($user),
            'todayCheckIn' => $today?->check_in_at->timezone($tz)->format('h:i A'),
            'todayLateMinutes' => $today?->late_minutes ?? 0,
            'presentDays' => $month->count(),
            'lateDays' => $month->where('late_minutes', '>', 0)->count(),
            'history' => $month->map(fn (Attendance $a) => [
                'id' => $a->id,
                'date' => $a->date->format('D, d M'),
                'check_in' => $a->check_in_at->timezone($tz)->format('h:i A'),
                'late_minutes' => $a->late_minutes,
            ])->values(),
        ]);
    }
}
