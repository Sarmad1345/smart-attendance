<?php

use App\Http\Controllers\Api\CheckInController;
use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Support\Facades\Route;

// Called by the PowerShell script on employee laptops.
Route::middleware([AuthenticateDevice::class, 'throttle:check-in'])->group(function () {
    Route::post('attendance/check-in', CheckInController::class)->name('api.attendance.check-in');
});
