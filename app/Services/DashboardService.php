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
        $holiday = Holiday::onDate($today)->first();
        $leaves = Leave::covering($today)->get()->keyBy('user_id');

        $employees->each(function (User $u) use ($today, $holiday, $leaves) {
            $attendance = $u->attendances->first();
            $leave = $leaves->get($u->id);

            $status = match (true) {
                $attendance !== null => $attendance->late_minutes > 0 ? 'late' : 'present',
                $holiday !== null => 'holiday',
                $leave !== null => 'leave',
                ! $u->worksOn($today) => 'off',
                default => 'absent',
            };

            $u->setAttribute('today_status', $status);
            $u->setAttribute('today_status_label', match ($status) {
                'holiday' => $holiday->name,
                'leave' => $leave->note,
                default => null,
            });
        });

        $absent = $employees->where('today_status', 'absent')->count();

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
