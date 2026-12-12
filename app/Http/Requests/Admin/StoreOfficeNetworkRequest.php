<?php

namespace App\Http\Requests\Admin;

use App\Enums\NetworkType;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfficeNetworkRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(NetworkType::class)],
            'user_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::Employee->value)],
            'ssid' => ['required', 'string', 'max:64'],
            'bssid' => ['required', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'public_ip' => ['nullable', 'ip'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['bssid.regex' => 'BSSID must look like a4:00:e2:27:23:04.'];
    }
}
