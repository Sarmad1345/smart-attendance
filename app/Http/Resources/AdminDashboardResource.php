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
        $attendance = $this->attendances->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'employee_code' => $this->employee_code,
            'check_in' => $attendance?->check_in_at->timezone(config('attendance.timezone'))->format('h:i A'),
            'late_minutes' => $attendance?->late_minutes ?? 0,
        ];
    }
}
