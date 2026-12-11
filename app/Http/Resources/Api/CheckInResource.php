<?php

namespace App\Http\Resources\Api;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Attendance */
class CheckInResource extends JsonResource
{
    public function __construct(Attendance $attendance, private readonly string $message)
    {
        parent::__construct($attendance);
    }

    public function toArray(Request $request): array
    {
        return [
            'message' => $this->message,
            'employee' => $this->user->name,
            'date' => $this->date->toDateString(),
            'check_in_at' => $this->check_in_at->timezone(config('attendance.timezone'))->toDateTimeString(),
            'late_minutes' => $this->late_minutes,
            'receipt' => Attendance::receiptFor($this->user_id, $this->check_in_at),
        ];
    }
}
