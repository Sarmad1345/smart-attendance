<?php

namespace App\Http\Controllers;

use App\Http\Resources\AdminDashboardResource;
use App\Http\Resources\EmployeeHistoryResource;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function __invoke(Request $request): Response
    {
        return $request->user()->isAdmin() ? $this->admin() : $this->employee($request);
    }

    private function admin(): Response
    {
        $overview = $this->dashboard->getAdminOverview();

        return Inertia::render('admin/Dashboard', [
            ...$overview,
            'rows' => AdminDashboardResource::collection($overview['rows'])->resolve(),
        ]);
    }

    private function employee(Request $request): Response
    {
        $overview = $this->dashboard->getEmployeeOverview($request->user());

        return Inertia::render('employee/Dashboard', [
            ...$overview,
            'history' => EmployeeHistoryResource::collection($overview['history'])->resolve(),
        ]);
    }
}
