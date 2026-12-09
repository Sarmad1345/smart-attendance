<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Local test data. Safe to run more than once.
 *
 * Test logins (local only, change before production):
 *   admin@smart-attendance.test    / password   (admin)
 *   employee@smart-attendance.test / password   (employee)
 */

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@smart-attendance.test']);
        $admin->forceFill([
            'name' => 'Admin',
            'password' => 'password',
            'role' => Role::Admin,
            'email_verified_at' => now(),
        ])->save();

        $employee = User::firstOrNew(['email' => 'employee@smart-attendance.test']);
        $employee->forceFill([
            'name' => 'Test Employee',
            'employee_code' => 'EMP-001',
            'password' => 'password',
            'role' => Role::Employee,
            'email_verified_at' => now(),
        ])->save();

        // Testing Wi-Fi (home router). Replace with the office routers in production.
        OfficeNetwork::updateOrCreate(
            ['ssid' => 'Potato Pro Max'],
            [
                'name' => 'Testing Wi-Fi',
                'bssid' => 'a4:00:e2:27:23:04',
                'public_ip' => '151.123.149.22',
                'is_active' => true,
            ],
        );

        // One test laptop for the employee. The plain token is saved once to storage
        // so the PowerShell script can use it while testing.
        if (! $employee->devices()->exists()) {
            [, $plainToken] = Device::register($employee, 'Test Laptop');
            Storage::disk('local')->put('test-device-token.txt', $plainToken);
            $this->command?->info('Test de7vice token saved to storage/app/private/test-device-token.txt');
        }
    }
}
