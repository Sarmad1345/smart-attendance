<?php

namespace App\Http\Resources;

use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Leave */
class LeaveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'employee' => $this->user->name,
            'employee_code' => $this->user->employee_code,
            'from' => $this->start_date->format('D, d M Y'),
            'to' => $this->end_date->format('D, d M Y'),
            'days' => $this->start_date->diffInDays($this->end_date) + 1,
            'note' => $this->note,
            // Raw values for the edit form.
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
        ];
    }
}
