<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'employee_code' => $this->employee_code,
            'devices_count' => $this->devices_count,
            'timing' => Attendance::officeHoursLabel($this->resource).($this->works_saturday ? '' : ' · Sat off'),
            'custom_timing' => (bool) ($this->shift_start || $this->shift_end),
        ];
    }
}
