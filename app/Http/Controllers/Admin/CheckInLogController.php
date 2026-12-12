<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexCheckInLogRequest;
use App\Http\Resources\CheckInLogCollection;
use App\Services\CheckInLogService;
use Inertia\Inertia;
use Inertia\Response;

class CheckInLogController extends Controller
{
    public function __construct(private readonly CheckInLogService $logs) {}

    public function index(IndexCheckInLogRequest $request): Response
    {
        $filters = $request->filters();

        return Inertia::render('admin/logs/Index', [
            'filters' => $filters,
            'logs' => new CheckInLogCollection($this->logs->getListings($filters)),
            'last24h' => $this->logs->getRecentCounts(),
        ]);
    }
}
