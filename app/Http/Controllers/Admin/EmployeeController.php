<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $employees = User::where('role', Role::Employee)
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('employee_code', 'like', "%{$search}%")))
            ->withCount('devices')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => $user->toArray() + [
                'timing' => Attendance::officeHoursLabel($user).($user->works_saturday ? '' : ' · Sat off'),
                'custom_timing' => (bool) ($user->shift_start || $user->shift_end),
            ]);

        return Inertia::render('admin/employees/Index', [
            'employees' => $employees,
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/employees/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['employee_code'] = ($data['employee_code'] ?? null) ?: User::nextEmployeeCode();

        $employee = new User($data);
        $employee->forceFill(['role' => Role::Employee, 'email_verified_at' => now()])->save();

        return to_route('admin.employees.index')->with('success', "Employee {$employee->name} added.");
    }

    public function edit(User $employee): Response
    {
        $this->ensureEmployee($employee);

        return Inertia::render('admin/employees/Edit', [
            'employee' => $employee->only('id', 'name', 'email', 'employee_code', 'shift_start', 'shift_end', 'works_saturday'),
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $data = $this->validated($request, $employee);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        // Left empty: keep the current code, or make one if there is none yet.
        $data['employee_code'] = ($data['employee_code'] ?? null) ?: ($employee->employee_code ?: User::nextEmployeeCode());

        $employee->update($data);

        return to_route('admin.employees.index')->with('success', "Employee {$employee->name} updated.");
    }

    public function destroy(User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $employee->delete();

        return to_route('admin.employees.index')->with('success', "Employee {$employee->name} deleted.");
    }

    private function validated(Request $request, ?User $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($employee)],
            'employee_code' => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($employee)],
            'shift_start' => ['nullable', 'date_format:H:i'],
            'shift_end' => ['nullable', 'date_format:H:i'],
            'works_saturday' => ['sometimes', 'boolean'],
            'password' => [$employee ? 'nullable' : 'required', 'string', Password::defaults()],
        ]);
    }

    /** This controller only manages employees, never admin accounts. */
    private function ensureEmployee(User $user): void
    {
        abort_unless($user->role === Role::Employee, 404);
    }
}
