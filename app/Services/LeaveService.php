<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class LeaveService
{
    /** @return Collection<int, Leave> */
    public function getListings(): Collection
    {
        return Leave::with('user:id,name,employee_code')->orderByDesc('start_date')->get();
    }

    /** @return Collection<int, User> */
    public function getEmployeeOptions(): Collection
    {
        return User::where('role', Role::Employee)->orderBy('name')->get(['id', 'name', 'employee_code']);
    }

    public function createItem(array $data, User $actor): Leave
    {
        return Leave::create($data);
    }

    public function updateItem(Leave $leave, array $data, User $actor): Leave
    {
        $leave->update($data);

        return $leave;
    }

    public function deleteItem(Leave $leave, User $actor): void
    {
        $leave->delete();
    }
}
