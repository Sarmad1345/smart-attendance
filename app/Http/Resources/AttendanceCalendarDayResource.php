<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceCalendarDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $record = $this->resource['record'];

        return [
            'date' => $this->resource['date'],
            'day' => $this->resource['day'],
            'status' => $this->resource['status'],
            'label' => $this->resource['label'],
            'check_in' => $record?->check_in_at->timezone(config('attendance.timezone'))->format('h:i A'),
            'check_out' => $record?->checkOutInfo()['check_out'],
        ];
    }
}
