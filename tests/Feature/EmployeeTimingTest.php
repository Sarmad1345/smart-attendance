<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;

class EmployeeTimingTest extends TestCase
{
    use RefreshDatabase;

    public function test_late_is_measured_from_the_employees_own_start_time(): void
    {
        config(['attendance.office_start' => '10:00', 'attendance.grace_minutes' => 15]);
        $at = Carbon::parse('2026-12-11 11:00', 'Asia/Karachi');

        $this->assertSame(60, Attendance::lateMinutesFor($at, new User));
        $this->assertSame(0, Attendance::lateMinutesFor($at, new User(['shift_start' => '11:00'])));
        $this->assertSame(180, Attendance::lateMinutesFor($at, new User(['shift_start' => '08:00'])));
    }

    public function test_admin_can_set_an_employees_timing(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'A', 'email' => 'a@example.com', 'password' => 'secret-pass-123',
            'shift_start' => '12:00', 'shift_end' => '21:00',
        ])->assertSessionHasNoErrors();

        $employee = User::where('email', 'a@example.com')->firstOrFail();
        $this->assertSame('12:00 PM – 9:00 PM', Attendance::officeHoursLabel($employee));

        $this->actingAs($admin)->get(route('admin.employees.index'))->assertOk();
    }
}
