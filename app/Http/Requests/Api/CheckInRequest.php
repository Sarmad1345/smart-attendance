<?php

namespace App\Http\Requests\Api;

use App\Models\CheckInLog;
use App\Services\AttendanceService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'string', 'max:17'],
            // Optional, and a bad one is ignored rather than rejected.
            'receipt' => ['nullable'],
        ];
    }

    /** A rejected check-in still has to show on the Logs page. */
    protected function failedValidation(Validator $validator): void
    {
        app(AttendanceService::class)->logAttempt(
            $this->all(),
            $this->attributes->get('device'),
            $this->ip(),
            422,
            CheckInLog::VALIDATION_ERROR,
            $validator->errors()->first(),
        );

        parent::failedValidation($validator);
    }
}
