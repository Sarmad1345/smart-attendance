<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One employee's row for today; the user is loaded with today's attendance.
 *
 * @mixin User
 */
class AdminDashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tz = config('attendance.timezone');
        $attendance = $this->attendances->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'employee_code' => $this->employee_code,
            'status' => $this->today_status,
            'status_label' => $this->today_status_label,
            'check_in' => $attendance?->check_in_at->timezone($tz)->format('h:i A'),
            'check_out' => $attendance?->check_out_at?->timezone($tz)->format('h:i A'),
            'late_minutes' => $attendance?->late_minutes ?? 0,
        ];
    }
}
