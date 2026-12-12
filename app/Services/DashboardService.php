<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    /**
     * Today's attendance for every employee.
     *
     * @return array{today: string, officeHours: string, stats: array<string, int>, rows: Collection<int, User>}
     */
    public function getAdminOverview(): array
    {
        $tz = config('attendance.timezone');

        $employees = User::where('role', Role::Employee)
            ->with(['attendances' => fn ($q) => $q->whereDate('date', now($tz)->toDateString())])
            ->orderBy('name')
            ->get();

        $present = $employees->filter(fn (User $u) => $u->attendances->isNotEmpty());

        $today = now($tz);
        $isHoliday = Holiday::onDate($today)->exists();
        $onLeave = Leave::covering($today)->pluck('user_id');
        $absent = $isHoliday ? 0 : $employees
            ->reject(fn (User $u) => $present->contains($u) || ! $u->worksOn($today) || $onLeave->contains($u->id))
            ->count();

        return [
            'today' => now($tz)->format('l, d M Y'),
            'officeHours' => Attendance::officeHoursLabel(),
            'stats' => [
                'employees' => $employees->count(),
                'present' => $present->count(),
                'late' => $present->filter(fn (User $u) => $u->attendances->first()->late_minutes > 0)->count(),
                'absent' => $absent,
            ],
            'rows' => $employees,
        ];
    }

    /**
     * One employee's today and this month.
     *
     * @return array<string, mixed>
     */
    public function getEmployeeOverview(User $user): array
    {
        $tz = config('attendance.timezone');
        $now = now($tz);

        $month = $user->attendances()
            ->where('date', '>=', $now->copy()->startOfMonth()->toDateString())
            ->where('date', '<', $now->copy()->startOfMonth()->addMonth()->toDateString())
            ->orderByDesc('date')
            ->get();

        $today = $month->first(fn (Attendance $a) => $a->date->toDateString() === $now->toDateString());

        return [
            'today' => $now->format('l, d M Y'),
            'monthName' => $now->format('F Y'),
            'officeHours' => Attendance::officeHoursLabel($user),
            'todayCheckIn' => $today?->check_in_at->timezone($tz)->format('h:i A'),
            'todayLateMinutes' => $today?->late_minutes ?? 0,
            'presentDays' => $month->count(),
            'lateDays' => $month->where('late_minutes', '>', 0)->count(),
            'history' => $month,
        ];
    }
}
