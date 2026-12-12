<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Attendance */
class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tz = config('attendance.timezone');

        return [
            'id' => $this->id,
            'date' => $this->date->format('D, d M Y'),
            'employee' => $this->user->name,
            'employee_code' => $this->user->employee_code,
            'check_in' => $this->check_in_at->timezone($tz)->format('h:i A'),
            'late_minutes' => $this->late_minutes,
            ...$this->checkOutInfo(),
            'manual' => $this->source === 'manual',
            'note' => $this->note,
            // Raw values for the edit form.
            'day' => $this->date->toDateString(),
            'check_in_value' => $this->check_in_at->timezone($tz)->format('H:i'),
            'check_out_value' => $this->check_out_at?->timezone($tz)->format('H:i') ?? '',
        ];
    }
}
