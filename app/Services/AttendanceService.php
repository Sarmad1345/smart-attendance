<?php

namespace App\Services;

use App\Enums\Role;
use App\Http\Resources\Api\CheckInResource;
use App\Models\Attendance;
use App\Models\CheckInLog;
use App\Models\Device;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\OfficeNetwork;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class AttendanceService
{
    /**
     * One row per employee per day; later calls the same day just return the existing check-in.
     *
     * @return array{0: CheckInResource|array<string, string>, 1: int} response body and status
     */
    public function checkIn(array $data, Device $device, ?string $ip): array
    {
        $network = OfficeNetwork::active()->office()->matching($data['ssid'], $data['bssid'])->first();

        if (! $network) {
            $isHome = OfficeNetwork::active()
                ->home()
                ->forUser($device->user_id)
                ->matching($data['ssid'], $data['bssid'])
                ->exists();

            return $isHome
                ? $this->reject($data, $device, $ip, CheckInLog::HOME_NETWORK, 'Connected to home Wi-Fi; check-in skipped.', withResult: true)
                : $this->reject($data, $device, $ip, CheckInLog::NOT_OFFICE_NETWORK, 'Not connected to an office network.');
        }

        if ($this->isWrongIp($network, $ip)) {
            return $this->reject($data, $device, $ip, CheckInLog::WRONG_IP, 'Request did not come from the office network.');
        }

        $this->markSeen($device);

        $attendance = Attendance::todayFor($device->user_id)->first();
        $created = false;

        if (! $attendance) {
            // A valid receipt means this check-in already happened today: keep its original time.
            $receipt = $data['receipt'] ?? null;
            $original = Attendance::timeFromReceipt(is_string($receipt) ? $receipt : null, $device->user_id);

            if (! $original && $reason = Attendance::closedReason($device->user)) {
                return $this->reject($data, $device, $ip, CheckInLog::OUTSIDE_HOURS, $reason, withResult: true);
            }

            try {
                $checkInAt = $original ?? now();
                $attendance = Attendance::create([
                    'user_id' => $device->user_id,
                    'date' => now(config('attendance.timezone'))->toDateString(),
                    'device_id' => $device->id,
                    'office_network_id' => $network->id,
                    'check_in_at' => $checkInAt,
                    'late_minutes' => Attendance::lateMinutesFor($checkInAt, $device->user),
                    'ip_address' => $ip,
                ]);
                $created = true;
            } catch (UniqueConstraintViolationException) {
                // Two requests at the same moment: the other one already created today's row.
                $attendance = Attendance::todayFor($device->user_id)->first();
            }
        }

        $status = $created ? 201 : 200;
        $message = $created ? 'Checked in.' : 'Already checked in today.';

        $this->logAttempt($data, $device, $ip, $status, $created ? CheckInLog::SUCCESS : CheckInLog::ALREADY, $message);

        return [new CheckInResource($attendance->setRelation('user', $device->user), $message), $status];
    }

    /**
     * "I am still in the office", sent by the laptop every few minutes after check-in.
     * The last one of the day is the check-out time. Not written to the check-in log.
     *
     * @return array{0: array<string, mixed>, 1: int} response body and status
     */
    public function heartbeat(array $data, Device $device, ?string $ip): array
    {
        $network = OfficeNetwork::active()->office()->matching($data['ssid'], $data['bssid'])->first();

        if (! $network || $this->isWrongIp($network, $ip)) {
            return [['message' => 'Not connected to an office network.'], 403];
        }

        $this->markSeen($device);

        $attendance = Attendance::todayFor($device->user_id)->first();

        // A time the admin entered by hand is never overwritten.
        if ($attendance && $attendance->source !== 'manual') {
            $attendance->update(['check_out_at' => now()]);
        }

        return [['checked_in_today' => (bool) $attendance], 200];
    }

    /** Record one attempt so the admin can see it on the Logs page. */
    public function logAttempt(array $data, Device $device, ?string $ip, int $status, string $result, ?string $message): void
    {
        // The data may have failed validation, so it is not trusted to be short or even a string.
        $text = fn (mixed $value) => is_scalar($value) ? Str::limit((string) $value, 64, '') : '';

        CheckInLog::record([
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'ssid' => $text($data['ssid'] ?? null),
            'bssid' => $text($data['bssid'] ?? null),
            'ip_address' => $ip,
            'status' => $status,
            'result' => $result,
            'message' => $message,
        ]);
    }

    /** @return array{0: array<string, string>, 1: int} */
    private function reject(array $data, Device $device, ?string $ip, string $result, string $message, bool $withResult = false): array
    {
        $this->logAttempt($data, $device, $ip, 403, $result, $message);

        return [['message' => $message] + ($withResult ? ['result' => $result] : []), 403];
    }

    private function isWrongIp(OfficeNetwork $network, ?string $ip): bool
    {
        return config('attendance.check_public_ip') && $network->public_ip && $network->public_ip !== $ip;
    }

    /**
     * One month of attendance for the admin report, with present and late days per employee.
     *
     * @param  array{month?: ?string, user_id?: ?int}  $filters
     * @return array{filters: array{month: string, user_id: ?int}, monthName: string, officeHours: string, employees: Collection<int, User>, summary: Collection<int, User>, records: Collection<int, Attendance>, calendar: list<array<string, mixed>>}
     */
    public function getListings(array $filters): array
    {
        $date = $filters['date'] ?? null;
        $month = $this->monthFrom($date ? ['month' => substr($date, 0, 7)] : $filters);
        $userId = $filters['user_id'] ?? null;
        $records = $this->monthRecords($month, $userId);
        $chosen = $userId ? User::where('role', Role::Employee)->find($userId) : null;

        $employees = User::where('role', Role::Employee)->orderBy('name')->get(['id', 'name', 'employee_code']);

        $presentDays = $records->countBy('user_id');
        $lateDays = $records->where('late_minutes', '>', 0)->countBy('user_id');

        $summary = $employees
            ->when($userId, fn ($c) => $c->where('id', $userId))
            ->each(fn (User $u) => $u->setAttribute('present_days', $presentDays->get($u->id, 0))
                ->setAttribute('late_days', $lateDays->get($u->id, 0)))
            ->values();

        return [
            'filters' => ['month' => $month->format('Y-m'), 'date' => $date, 'user_id' => $userId],
            'monthName' => $month->format('F Y'),
            'officeHours' => Attendance::officeHoursLabel(),
            'employees' => $employees,
            'summary' => $summary,
            'records' => $date ? $records->filter(fn (Attendance $a) => $a->date->toDateString() === $date)->values() : $records,
            'calendar' => $chosen ? $this->getCalendar($chosen, $month, $records) : [],
        ];
    }

    /**
     * The month as one row per employee per day, up to today, for the CSV file.
     *
     * @param  array{month?: ?string, user_id?: ?int}  $filters
     * @return array{filename: string, rows: list<array<string, mixed>>}
     */
    public function getExport(array $filters): array
    {
        $month = $this->monthFrom($filters);
        $userId = $filters['user_id'] ?? null;
        $records = $this->monthRecords($month, $userId)->groupBy('user_id');
        $today = now(config('attendance.timezone'))->toDateString();

        $employees = User::where('role', Role::Employee)
            ->when($userId, fn ($q) => $q->where('id', $userId))
            ->orderBy('name')
            ->get();

        $rows = [];

        foreach ($employees as $employee) {
            $joined = $employee->created_at->timezone(config('attendance.timezone'))->toDateString();

            foreach ($this->getCalendar($employee, $month, $records->get($employee->id, new Collection)) as $day) {
                // Skip future days and days before joining.
                if ($day['status'] === null || $day['date'] > $today || (! $day['record'] && $day['date'] < $joined)) {
                    continue;
                }

                $rows[] = $day + ['employee' => $employee];
            }
        }

        return ['filename' => "attendance-{$month->format('Y-m')}.csv", 'rows' => $rows];
    }

    private function monthFrom(array $filters): CarbonImmutable
    {
        $tz = config('attendance.timezone');

        return isset($filters['month'])
            ? CarbonImmutable::createFromFormat('Y-m', $filters['month'], $tz)->startOfMonth()
            : CarbonImmutable::now($tz)->startOfMonth();
    }

    /** @return Collection<int, Attendance> */
    private function monthRecords(CarbonImmutable $month, ?int $userId): Collection
    {
        return Attendance::with('user:id,name,employee_code,shift_start,shift_end')
            ->where('date', '>=', $month->toDateString())
            ->where('date', '<', $month->addMonth()->toDateString())
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('date')
            ->orderBy('check_in_at')
            ->get();
    }

    /**
     * Every day of the month for one employee.
     *
     * @param  Collection<int, Attendance>  $records
     * @return list<array{date: string, day: int, status: ?string, label: ?string, record: ?Attendance}>
     */
    private function getCalendar(User $employee, CarbonImmutable $month, Collection $records): array
    {
        $tz = config('attendance.timezone');
        $today = CarbonImmutable::now($tz)->toDateString();
        $joined = $employee->created_at->timezone($tz)->toDateString();
        $last = $month->endOfMonth();

        $byDate = $records->keyBy(fn (Attendance $a) => $a->date->toDateString());
        $holidays = Holiday::whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $last->toDateString())
            ->get()
            ->keyBy(fn (Holiday $h) => $h->date->toDateString());
        $leaves = $employee->leaves()->overlapping($month, $last)->get();

        $days = [];

        for ($day = $month; $day->lte($last); $day = $day->addDay()) {
            $date = $day->toDateString();
            $record = $byDate->get($date);
            $holiday = $holidays->get($date);
            $leave = $leaves->first(fn (Leave $l) => $l->start_date->toDateString() <= $date && $l->end_date->toDateString() >= $date);

            // A record wins over time off.
            $status = match (true) {
                $record !== null => $record->late_minutes > 0 ? 'late' : 'present',
                $holiday !== null => 'holiday',
                $leave !== null => 'leave',
                ! $employee->worksOn($day) => 'off',
                $date < $today && $date >= $joined => 'absent',
                default => null,
            };

            $days[] = [
                'date' => $date,
                'day' => $day->day,
                'status' => $status,
                'label' => match ($status) {
                    'holiday' => $holiday->name,
                    'leave' => $leave->note,
                    default => null,
                },
                'record' => $record,
            ];
        }

        return $days;
    }

    /** Add attendance by hand, e.g. when the office Wi-Fi was down. */
    public function createItem(array $data, User $actor): Attendance
    {
        $employee = User::findOrFail($data['user_id']);

        return Attendance::create(['user_id' => $employee->id, 'date' => $data['date']] + $this->manualValues($data, $data['date'], $employee, $actor));
    }

    public function updateItem(Attendance $attendance, array $data, User $actor): Attendance
    {
        $attendance->update($this->manualValues($data, $attendance->date->toDateString(), $attendance->user, $actor));

        return $attendance;
    }

    /** Turn the office-time form values into what the database stores, and record who did it. */
    private function manualValues(array $data, string $date, User $employee, User $actor): array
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
            'edited_by' => $actor->id,
        ];
    }

    /** A request from the office means the script works again, so any old error is cleared. */
    private function markSeen(Device $device): void
    {
        $device->forceFill(['last_seen_at' => now(), 'agent_error' => null, 'agent_error_at' => null])->save();
    }
}
