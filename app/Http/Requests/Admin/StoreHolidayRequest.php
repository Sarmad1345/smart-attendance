<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHolidayRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date', Rule::unique('holidays', 'date')->ignore($this->route('holiday'))],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['date.unique' => 'There is already a holiday on this date.'];
    }
}
