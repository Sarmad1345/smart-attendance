<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CheckInLogController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\OfficeNetworkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\EnrollController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\Attendance;
use App\Support\AdminContact;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'officeHours' => Attendance::officeHoursLabel(),
        'graceMinutes' => (int) config('attendance.grace_minutes', 15),
        'enrollTtlMinutes' => (int) config('attendance.enroll_ttl_minutes', 15),
        'adminContact' => AdminContact::resolve(),
    ]);
})->name('home');

// Serves the PowerShell bootstrapper the employee runs with: irm .../enroll/CODE | iex
Route::get('enroll/{code}', [EnrollController::class, 'script'])
    ->middleware('throttle:enroll-script')
    ->name('enroll.script');

// Serves the agent scripts so the bootstrapper can download them.
Route::get('agent/install.ps1', [EnrollController::class, 'installScript'])->name('agent.install');
Route::get('agent/checkin.ps1', [EnrollController::class, 'checkinScript'])->name('agent.checkin');

// Public setup guide so anyone can read onboarding steps or test server connectivity before logging in.
Route::get('docs', DocsController::class)->name('docs');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware(EnsureUserIsAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::resource('employees', EmployeeController::class)->except('show');

        Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
        Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::patch('devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::post('devices/{device}/enrollment', [DeviceController::class, 'enrollment'])->name('devices.enrollment');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

        Route::resource('networks', OfficeNetworkController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::put('attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');

        Route::get('logs', [CheckInLogController::class, 'index'])->name('logs.index');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
