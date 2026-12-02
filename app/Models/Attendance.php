<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    /**
     * Minutes a check-in is after office start (0 = on time).
     * Within the grace period counts as on time.
     */
    public static function lateMinutesFor(CarbonInterface $checkInAt): int
    {
        $tz = config('attendance.timezone');
        $local = $checkInAt->copy()->timezone($tz);
        [$hour, $minute] = array_map('intval', explode(':', config('attendance.office_start')));
        $start = $local->copy()->setTime($hour, $minute);

        $late = (int) floor($start->diffInMinutes($local, false));

        return $late > config('attendance.grace_minutes') ? $late : 0;
    }

    /** "9:00 AM – 7:00 PM" for showing in the UI. */
    public static function officeHoursLabel(): string
    {
        $fmt = fn (string $time) => \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i A');

        return $fmt(config('attendance.office_start')).' – '.$fmt(config('attendance.office_end'));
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
