<?php

namespace App\Http\Resources\Api;

use App\Enums\NetworkType;
use App\Models\OfficeNetwork;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OfficeNetwork */
class AgentNetworkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'type' => $this->when($this->type !== NetworkType::Home, fn () => $this->type->value),
            'ssid' => $this->ssid,
            'bssid' => $this->bssid,
        ];
    }
}
