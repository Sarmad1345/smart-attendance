<?php

namespace App\Http\Resources;

use App\Models\CheckInLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CheckInLog */
class CheckInLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'time' => $this->created_at?->timezone(config('attendance.timezone'))->format('d M Y, h:i:s A'),
            'employee' => $this->user?->name,
            'employee_code' => $this->user?->employee_code,
            'device' => $this->device?->name,
            'ssid' => $this->ssid,
            'bssid' => $this->bssid,
            'ip_address' => $this->ip_address,
            'status' => $this->status,
            'result' => $this->result,
            'message' => $this->message,
        ];
    }
}
