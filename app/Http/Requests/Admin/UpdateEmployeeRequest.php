<?php

namespace App\Http\Requests\Admin;

class UpdateEmployeeRequest extends StoreEmployeeRequest
{
    /** Left empty on edit: keep the current password. */
    protected function passwordPresence(): string
    {
        return 'nullable';
    }
}
