<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreEmployeeRequest extends FormRequest
{
    public function rules(): array
    {
        // Null when adding, the employee being edited when updating.
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($employee)],
            'employee_code' => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($employee)],
            'shift_start' => ['nullable', 'date_format:H:i'],
            'shift_end' => ['nullable', 'date_format:H:i'],
            'works_saturday' => ['sometimes', 'boolean'],
            'password' => [$this->passwordPresence(), 'string', Password::defaults()],
        ];
    }

    protected function passwordPresence(): string
    {
        return 'required';
    }
}
