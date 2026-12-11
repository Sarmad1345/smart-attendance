<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        $records = Attendance::with('user:id,name,employee_code,shift_start,shift_end')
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
                ...$a->checkOutInfo(),
                'manual' => $a->source === 'manual',
                'note' => $a->note,
                // Raw values for the edit form.
                'day' => $a->date->toDateString(),
                'check_in_value' => $a->check_in_at->timezone($tz)->format('H:i'),
                'check_out_value' => $a->check_out_at?->timezone($tz)->format('H:i') ?? '',
            ])->values(),
        ]);
    }

    /** Add attendance by hand, e.g. when the office Wi-Fi was down. */
    public function store(Request $request): RedirectResponse
    {
        $today = now(config('attendance.timezone'))->toDateString();
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Employee->value)],
            'date' => ['required', 'date_format:Y-m-d', "before_or_equal:{$today}"],
        ] + $this->timeRules());

        if (Attendance::where('user_id', $data['user_id'])->whereDate('date', $data['date'])->exists()) {
            throw ValidationException::withMessages(['date' => 'This employee already has attendance on this date. Edit it instead.']);
        }

        $employee = User::findOrFail($data['user_id']);

        Attendance::create(['user_id' => $employee->id, 'date' => $data['date']] + $this->manualValues($request, $data, $data['date'], $employee));

        return back()->with('success', "Attendance added for {$employee->name}.");
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $request->validate($this->timeRules());

        $attendance->update($this->manualValues($request, $data, $attendance->date->toDateString(), $attendance->user));

        return back()->with('success', "Attendance updated for {$attendance->user->name}.");
    }

    private function timeRules(): array
    {
        return [
            'check_in' => ['required', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i', 'after:check_in'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Turn the office-time form values into what the database stores, and record who did it. */
    private function manualValues(Request $request, array $data, string $date, User $employee): array
    {
        $at = fn (string $time) => CarbonImmutable::createFromFormat('Y-m-d H:i', "{$date} {$time}", config('attendance.timezone'))
            ->setTimezone(config('app.timezone'));
        $checkIn = $at($data['check_in']);

        return [
            'check_in_at' => $checkIn,
            'check_out_at' => empty($data['check_out']) ? null : $at($data['check_out']),
            'late_minutes' => Attendance::lateMinutesFor($checkIn, $employee),
            'source' => 'manual',
            'note' => $data['note'] ?? null,
            'edited_by' => $request->user()->id,
        ];
    }
}
