<?php

namespace App\Http\Resources;

use App\Models\OfficeNetwork;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OfficeNetwork */
class OfficeNetworkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'user_id' => $this->user_id,
            'employee' => $this->user?->name,
            'employee_code' => $this->user?->employee_code,
            'ssid' => $this->ssid,
            'bssid' => $this->bssid,
            'public_ip' => $this->public_ip,
            'is_active' => $this->is_active,
        ];
    }
}
