<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class AgentErrorRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'error' => ['required', 'string', 'max:500'],
        ];
    }
}
