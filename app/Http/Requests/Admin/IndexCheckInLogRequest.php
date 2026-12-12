<?php

namespace App\Http\Requests\Admin;

use App\Models\CheckInLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCheckInLogRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'result' => ['nullable', Rule::in([
                CheckInLog::SUCCESS, CheckInLog::ALREADY, CheckInLog::INVALID_TOKEN,
                CheckInLog::NOT_OFFICE_NETWORK, CheckInLog::HOME_NETWORK,
                CheckInLog::WRONG_IP, CheckInLog::VALIDATION_ERROR,
            ])],
            'only_errors' => ['nullable', 'boolean'],
        ];
    }

    /** @return array{result: ?string, only_errors: bool} */
    public function filters(): array
    {
        $data = $this->validated();

        return ['result' => $data['result'] ?? null, 'only_errors' => (bool) ($data['only_errors'] ?? false)];
    }
}
