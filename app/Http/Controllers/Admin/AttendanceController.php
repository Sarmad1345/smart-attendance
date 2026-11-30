<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $tz = config('attendance.timezone');

        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'user_id' => ['nullable', 'integer'],
        ]);

        $month = isset($data['month'])
            ? CarbonImmutable::createFromFormat('Y-m', $data['month'], $tz)->startOfMonth()
            : CarbonImmutable::now($tz)->startOfMonth();
        $userId = $data['user_id'] ?? null;

        $records = Attendance::with('user:id,name,employee_code')
            ->where('date', '>=', $month->toDateString())
            ->where('date', '<', $month->addMonth()->toDateString())
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('date')
            ->orderBy('check_in_at')
            ->get();

        $employees = User::where('role', Role::Employee)->orderBy('name')->get(['id', 'name', 'employee_code']);

        $presentDays = $records->countBy('user_id');
        $lateDays = $records->where('late_minutes', '>', 0)->countBy('user_id');

        return Inertia::render('admin/attendance/Index', [
            'filters' => ['month' => $month->format('Y-m'), 'user_id' => $userId],
            'monthName' => $month->format('F Y'),
            'officeHours' => Attendance::officeHoursLabel(),
            'employees' => $employees,
            'summary' => $employees
                ->when($userId, fn ($c) => $c->where('id', $userId))
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'employee_code' => $u->employee_code,
                    'present_days' => $presentDays->get($u->id, 0),
                    'late_days' => $lateDays->get($u->id, 0),
                ])->values(),
            'records' => $records->map(fn (Attendance $a) => [
                'id' => $a->id,
                'date' => $a->date->format('D, d M Y'),
                'employee' => $a->user->name,
                'employee_code' => $a->user->employee_code,
                'check_in' => $a->check_in_at->timezone($tz)->format('h:i A'),
                'late_minutes' => $a->late_minutes,
            ])->values(),
        ]);
    }
}
