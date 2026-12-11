<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CheckInRequest;
use App\Http\Requests\Api\HeartbeatRequest;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendances) {}

    public function checkIn(CheckInRequest $request): JsonResponse
    {
        [$body, $status] = $this->attendances->checkIn($request->validated(), $request->attributes->get('device'), $request->ip());

        return response()->json($body, $status);
    }

    public function heartbeat(HeartbeatRequest $request): JsonResponse
    {
        [$body, $status] = $this->attendances->heartbeat($request->validated(), $request->attributes->get('device'), $request->ip());

        return response()->json($body, $status);
    }
}
