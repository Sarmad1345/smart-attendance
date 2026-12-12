<?php

namespace App\Http\Resources;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Device */
class DeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tz = config('attendance.timezone');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'employee' => $this->user->name,
            'employee_code' => $this->user->employee_code,
            'last_seen' => $this->last_seen_at?->timezone($tz)->format('d M Y, h:i A'),
            'error' => $this->agent_error,
            'error_at' => $this->agent_error_at?->timezone($tz)->format('d M, h:i A'),
        ];
    }
}
