<?php

namespace App\Http\Resources;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A laptop as its owner sees it on the docs page.
 *
 * @mixin Device
 */
class OwnDeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'last_seen' => $this->last_seen_at?->timezone(config('attendance.timezone'))->format('d M Y, h:i A'),
        ];
    }
}
