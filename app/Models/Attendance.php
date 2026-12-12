<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'office_network_id',
        'date',
        'check_in_at',
        'check_out_at',
        'late_minutes',
        'ip_address',
        'source',
        'note',
        'edited_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'late_minutes' => 'integer',
        ];
    }

    /** Why this employee cannot start a new attendance right now, or null if they can. */
    public static function closedReason(User $user): ?string
    {
        $now = now(config('attendance.timezone'));

        if (! $user->worksOn($now)) {
            return 'Today is a day off.';
        }

        if (Holiday::onDate($now)->exists()) {
            return 'Today is a holiday.';
        }

        if ($user->leaves()->covering($now)->exists()) {
            return 'You are on leave today.';
        }

        $opens = $now->copy()->setTimeFromTimeString($user->officeStart())->subMinutes(config('attendance.early_minutes'));
        $closes = $now->copy()->setTimeFromTimeString($user->officeEnd());

        return $now->lt($opens) || $now->gt($closes) ? 'Outside office hours.' : null;
    }

    /**
     * What to show as check-out. While the laptop is still reporting from the office today,
     * the employee has not left yet.
     *
     * @return array{check_out: ?string, in_office: bool, early_minutes: int}
     */
    public function checkOutInfo(): array
    {
        $out = $this->check_out_at?->copy()->timezone(config('attendance.timezone'));

        if (! $out) {
            return ['check_out' => null, 'in_office' => false, 'early_minutes' => 0];
        }

        if ($this->source !== 'manual' && $this->check_out_at->gt(now()->subMinutes(20))) {
            return ['check_out' => null, 'in_office' => true, 'early_minutes' => 0];
        }

        $end = $out->copy()->setTimeFromTimeString($this->user->officeEnd());

        return [
            'check_out' => $out->format('h:i A'),
            'in_office' => false,
            'early_minutes' => $out->lt($end) ? (int) $out->diffInMinutes($end) : 0,
        ];
    }

    /**
     * Minutes a check-in is after office start (0 = on time).
     * Within the grace period counts as on time.
     */
    public static function lateMinutesFor(CarbonInterface $checkInAt, ?User $user = null): int
    {
        $tz = config('attendance.timezone');
        $local = $checkInAt->copy()->timezone($tz);
        [$hour, $minute] = array_map('intval', explode(':', $user?->officeStart() ?? config('attendance.office_start')));
        $start = $local->copy()->setTime($hour, $minute);

        $late = (int) floor($start->diffInMinutes($local, false));

        return $late > config('attendance.grace_minutes') ? $late : 0;
    }

    /**
     * Signed proof of an employee's check-in time. The laptop keeps it, so if today's row
     * disappears it can be restored with the original time. It cannot be forged or edited,
     * because only the server knows the signing key.
     */
    public static function receiptFor(int $userId, CarbonInterface $checkInAt): string
    {
        $timestamp = $checkInAt->getTimestamp();

        return $timestamp.'.'.hash_hmac('sha256', "attendance|{$userId}|{$timestamp}", (string) config('app.key'));
    }

    /** The time inside a receipt, only if it is genuine, belongs to this employee and is from today. */
    public static function timeFromReceipt(?string $receipt, int $userId): ?Carbon
    {
        $timestamp = (int) strtok((string) $receipt, '.');
        if ($timestamp <= 0) {
            return null;
        }

        $time = Carbon::createFromTimestamp($timestamp, config('app.timezone'));

        if (! hash_equals(static::receiptFor($userId, $time), (string) $receipt)) {
            return null;
        }

        $tz = config('attendance.timezone');
        $isToday = $time->copy()->timezone($tz)->isSameDay(now($tz));

        return $isToday && $time->lte(now()) ? $time : null;
    }

    /** "10:00 AM – 7:00 PM" for showing in the UI: the employee's timing, or the company's. */
    public static function officeHoursLabel(?User $user = null): string
    {
        $fmt = fn (string $time) => \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i A');

        return $fmt($user?->officeStart() ?? config('attendance.office_start'))
            .' – '.$fmt($user?->officeEnd() ?? config('attendance.office_end'));
    }

    /** This employee's row for today, by the office calendar. */
    public function scopeTodayFor(Builder $query, int $userId): void
    {
        $query->where('user_id', $userId)
            ->whereDate('date', now(config('attendance.timezone'))->toDateString());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function officeNetwork(): BelongsTo
    {
        return $this->belongsTo(OfficeNetwork::class);
    }
}
