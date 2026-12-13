<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLeaveRequest;
use App\Http\Requests\Admin\UpdateLeaveRequest;
use App\Http\Resources\EmployeeOptionResource;
use App\Http\Resources\LeaveCollection;
use App\Models\Leave;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaves) {}

    public function index(): Response
    {
        return Inertia::render('admin/leaves/Index', [
            'leaves' => new LeaveCollection($this->leaves->getListings()),
            'employees' => EmployeeOptionResource::collection($this->leaves->getEmployeeOptions())->resolve(),
        ]);
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $leave = $this->leaves->createItem($request->validated(), $request->user());

        return back()->with('success', "Leave added for {$leave->user->name}.");
    }

    public function update(UpdateLeaveRequest $request, Leave $leave): RedirectResponse
    {
        $leave = $this->leaves->updateItem($leave, $request->validated(), $request->user());

        return back()->with('success', "Leave updated for {$leave->user->name}.");
    }

    public function destroy(Request $request, Leave $leave): RedirectResponse
    {
        $this->leaves->deleteItem($leave, $request->user());

        return back()->with('success', 'Leave removed.');
    }
}
