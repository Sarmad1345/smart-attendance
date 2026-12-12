<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Attendance */
class EmployeeHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->format('D, d M'),
            'check_in' => $this->check_in_at->timezone(config('attendance.timezone'))->format('h:i A'),
            'late_minutes' => $this->late_minutes,
        ];
    }
}
