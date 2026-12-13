<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexAttendanceRequest;
use App\Http\Requests\Admin\StoreAttendanceRequest;
use App\Http\Requests\Admin\UpdateAttendanceRequest;
use App\Http\Resources\AttendanceCalendarDayResource;
use App\Http\Resources\AttendanceCollection;
use App\Http\Resources\AttendanceExportRowResource;
use App\Http\Resources\AttendanceSummaryResource;
use App\Http\Resources\EmployeeOptionResource;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendances) {}

    public function index(IndexAttendanceRequest $request): Response
    {
        $listing = $this->attendances->getListings($request->validated());

        return Inertia::render('admin/attendance/Index', [
            'filters' => $listing['filters'],
            'monthName' => $listing['monthName'],
            'officeHours' => $listing['officeHours'],
            'employees' => EmployeeOptionResource::collection($listing['employees'])->resolve(),
            'summary' => AttendanceSummaryResource::collection($listing['summary'])->resolve(),
            'records' => new AttendanceCollection($listing['records']),
            'calendar' => AttendanceCalendarDayResource::collection($listing['calendar'])->resolve(),
        ]);
    }

    public function export(IndexAttendanceRequest $request): StreamedResponse
    {
        $export = $this->attendances->getExport($request->validated());
        $rows = AttendanceExportRowResource::collection($export['rows'])->resolve();

        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');
            // BOM so Excel reads UTF-8.
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, AttendanceExportRowResource::HEADER, escape: '');

            foreach ($rows as $row) {
                fputcsv($file, $row, escape: '');
            }

            fclose($file);
        }, $export['filename'], ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $attendance = $this->attendances->createItem($request->validated(), $request->user());

        return back()->with('success', "Attendance added for {$attendance->user->name}.");
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $attendance = $this->attendances->updateItem($attendance, $request->validated(), $request->user());

        return back()->with('success', "Attendance updated for {$attendance->user->name}.");
    }
}
