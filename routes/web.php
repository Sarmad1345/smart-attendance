<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CheckInLogController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\OfficeNetworkController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware(EnsureUserIsAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::resource('employees', EmployeeController::class)->except('show');

        Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
        Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::patch('devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::post('devices/{device}/regenerate-token', [DeviceController::class, 'regenerateToken'])->name('devices.regenerate-token');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

        Route::resource('networks', OfficeNetworkController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');

        Route::get('logs', [CheckInLogController::class, 'index'])->name('logs.index');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
