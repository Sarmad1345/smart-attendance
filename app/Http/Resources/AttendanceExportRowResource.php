<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceExportRowResource extends JsonResource
{
    /** Column titles, in the order of toArray(). */
    public const HEADER = ['Date', 'Employee', 'Code', 'Status', 'Check-in', 'Check-out', 'Late (min)', 'Note'];

    public function toArray(Request $request): array
    {
        $record = $this->resource['record'];
        $employee = $this->resource['employee'];

        return [
            $this->resource['date'],
            $this->text($employee->name),
            $this->text($employee->employee_code),
            ucfirst($this->resource['status']),
            $record?->check_in_at->timezone(config('attendance.timezone'))->format('h:i A') ?? '',
            $record?->checkOutInfo()['check_out'] ?? '',
            $record?->late_minutes ?? '',
            $this->text($this->resource['label'] ?? $record?->note),
        ];
    }

    /** Stop Excel reading a formula. */
    private function text(?string $value): string
    {
        $value ??= '';

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
