<?php

namespace App\Support;

use App\Models\Attendance;

class OfficeInfo
{
    /**
     * @return array{officeHours: string, graceMinutes: int, enrollTtlMinutes: int}
     */
    public static function resolve(): array
    {
        return [
            'officeHours' => Attendance::officeHoursLabel(),
            'graceMinutes' => (int) config('attendance.grace_minutes', 15),
            'enrollTtlMinutes' => self::enrollTtlMinutes(),
        ];
    }

    public static function enrollTtlMinutes(): int
    {
        return (int) config('attendance.enroll_ttl_minutes', 15);
    }
}
