<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeCollection;
use App\Http\Resources\EmployeeFormResource;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employees) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/employees/Index', [
            'employees' => new EmployeeCollection($this->employees->getListings(['search' => $search])),
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/employees/Create');
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = $this->employees->createItem($request->validated(), $request->user());

        return to_route('admin.employees.index')->with('success', "Employee {$employee->name} added.");
    }

    public function edit(User $employee): Response
    {
        return Inertia::render('admin/employees/Edit', [
            'employee' => new EmployeeFormResource($employee),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        $this->employees->updateItem($employee, $request->validated(), $request->user());

        return to_route('admin.employees.index')->with('success', "Employee {$employee->name} updated.");
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        $this->employees->deleteItem($employee, $request->user());

        return to_route('admin.employees.index')->with('success', "Employee {$employee->name} deleted.");
    }
}
