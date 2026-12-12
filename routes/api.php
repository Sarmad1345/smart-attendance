<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\EnrollController;
use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Support\Facades\Route;

// Called by the PowerShell script on employee laptops.
// The throttle comes first, so requests over the limit never reach the database.
Route::middleware(['throttle:check-in', AuthenticateDevice::class])->group(function () {
    Route::post('attendance/check-in', [AttendanceController::class, 'checkIn'])->name('api.attendance.check-in');
    Route::post('attendance/heartbeat', [AttendanceController::class, 'heartbeat'])->name('api.attendance.heartbeat');
    Route::post('agent/error', [AgentController::class, 'error'])->name('api.agent.error');
    Route::get('agent/networks', [AgentController::class, 'networks'])->name('api.agent.networks');
});

Route::post('enroll', [EnrollController::class, 'exchange'])
    ->middleware('throttle:enroll-exchange')
    ->name('api.enroll');
