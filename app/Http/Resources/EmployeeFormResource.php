<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The fields the Edit page fills its form with.
 *
 * @mixin User
 */
class EmployeeFormResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'employee_code' => $this->employee_code,
            'shift_start' => $this->shift_start,
            'shift_end' => $this->shift_end,
            'works_saturday' => $this->works_saturday,
        ];
    }
}
