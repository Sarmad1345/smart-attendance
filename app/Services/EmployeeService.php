<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class EmployeeService
{
    /** @param array{search?: string} $filters */
    public function getListings(array $filters): LengthAwarePaginator
    {
        $search = $filters['search'] ?? '';

        return User::where('role', Role::Employee)
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('employee_code', 'like', "%{$search}%")))
            ->withCount('devices')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
    }

    public function createItem(array $data, User $actor): User
    {
        $data['employee_code'] = ($data['employee_code'] ?? null) ?: User::nextEmployeeCode();

        $employee = new User($data);
        $employee->forceFill(['role' => Role::Employee, 'email_verified_at' => now()])->save();

        return $employee;
    }

    public function updateItem(User $employee, array $data, User $actor): User
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        // Left empty: keep the current code, or make one if there is none yet.
        $data['employee_code'] = ($data['employee_code'] ?? null) ?: ($employee->employee_code ?: User::nextEmployeeCode());

        $employee->update($data);

        return $employee;
    }

    public function deleteItem(User $employee, User $actor): void
    {
        $employee->delete();
    }
}
