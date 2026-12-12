<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Attendance;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceRequest extends UpdateAttendanceRequest
{
    public function rules(): array
    {
        $today = now(config('attendance.timezone'))->toDateString();

        return [
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Employee->value)],
            'date' => ['required', 'date_format:Y-m-d', "before_or_equal:{$today}"],
        ] + parent::rules();
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (Attendance::where('user_id', $this->input('user_id'))->whereDate('date', $this->input('date'))->exists()) {
                    $validator->errors()->add('date', 'This employee already has attendance on this date. Edit it instead.');
                }
            },
        ];
    }
}
