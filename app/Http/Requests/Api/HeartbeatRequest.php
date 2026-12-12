<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class HeartbeatRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'string', 'max:17'],
        ];
    }
}
