<?php

use App\Http\Controllers\Api\AgentErrorController;
use App\Http\Controllers\Api\AgentNetworkController;
use App\Http\Controllers\Api\CheckInController;
use App\Http\Controllers\Api\HeartbeatController;
use App\Http\Controllers\EnrollController;
use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Support\Facades\Route;

// Called by the PowerShell script on employee laptops.
// The throttle comes first, so requests over the limit never reach the database.
Route::middleware(['throttle:check-in', AuthenticateDevice::class])->group(function () {
    Route::post('attendance/check-in', CheckInController::class)->name('api.attendance.check-in');
    Route::post('attendance/heartbeat', HeartbeatController::class)->name('api.attendance.heartbeat');
    Route::post('agent/error', AgentErrorController::class)->name('api.agent.error');
    Route::get('agent/networks', AgentNetworkController::class)->name('api.agent.networks');
});

Route::post('enroll', [EnrollController::class, 'exchange'])
    ->middleware('throttle:enroll-exchange')
    ->name('api.enroll');
