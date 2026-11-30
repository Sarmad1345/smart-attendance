<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();

        return $admin;
    }

    private function employee(array $attributes = []): User
    {
        return User::factory()->create($attributes); // role defaults to employee
    }

    public function test_employee_cannot_open_admin_pages()
    {
        $this->actingAs($this->employee());

        foreach (['admin.employees.index', 'admin.devices.index', 'admin.networks.index', 'admin.attendance.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_admin_can_open_admin_pages()
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.employees.index'))->assertInertia(fn (Assert $p) => $p->component('admin/employees/Index'));
        $this->get(route('admin.employees.create'))->assertInertia(fn (Assert $p) => $p->component('admin/employees/Create'));
        $this->get(route('admin.devices.index'))->assertInertia(fn (Assert $p) => $p->component('admin/devices/Index'));
        $this->get(route('admin.networks.index'))->assertInertia(fn (Assert $p) => $p->component('admin/networks/Index'));
        $this->get(route('admin.attendance.index'))->assertInertia(fn (Assert $p) => $p->component('admin/attendance/Index'));
    }

    public function test_dashboard_depends_on_role()
    {
        $onTime = $this->employee();
        $late = $this->employee();
        $this->employee(); // absent
        $today = now('Asia/Karachi')->toDateString();
        Attendance::create(['user_id' => $onTime->id, 'date' => $today, 'check_in_at' => now(), 'late_minutes' => 0]);
        Attendance::create(['user_id' => $late->id, 'date' => $today, 'check_in_at' => now(), 'late_minutes' => 25]);

        $this->actingAs($this->admin())->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p
            ->component('admin/Dashboard')
            ->where('stats', ['employees' => 3, 'present' => 2, 'late' => 1, 'absent' => 1])
            ->where('officeHours', '9:00 AM – 7:00 PM'));

        $this->actingAs($late)->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p
            ->component('employee/Dashboard')
            ->where('presentDays', 1)
            ->where('lateDays', 1)
            ->where('todayLateMinutes', 25)
            ->whereNot('todayCheckIn', null));
    }

    public function test_admin_manages_employees()
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.employees.store'), [
            'name' => 'Ali Khan', 'email' => 'ali@example.com', 'employee_code' => 'EMP-010', 'password' => 'secret-pass-1',
        ])->assertRedirect(route('admin.employees.index'));

        $ali = User::where('email', 'ali@example.com')->firstOrFail();
        $this->assertSame(Role::Employee, $ali->role);

        $this->put(route('admin.employees.update', $ali), [
            'name' => 'Ali Raza', 'email' => 'ali@example.com', 'employee_code' => 'EMP-010', 'password' => '',
        ])->assertRedirect();
        $this->assertSame('Ali Raza', $ali->fresh()->name);

        $this->delete(route('admin.employees.destroy', $ali))->assertRedirect();
        $this->assertModelMissing($ali);
    }

    public function test_employee_routes_never_touch_admin_accounts()
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->get(route('admin.employees.edit', $admin))->assertNotFound();
        $this->delete(route('admin.employees.destroy', $admin))->assertNotFound();
    }

    public function test_admin_registers_device_and_sees_token_once()
    {
        $this->actingAs($this->admin());
        $employee = $this->employee();

        $response = $this->post(route('admin.devices.store'), ['user_id' => $employee->id, 'name' => 'Dell'])->assertRedirect();
        $token = $response->getSession()->get('deviceToken');

        $this->assertNotEmpty($token);
        $this->assertNotNull(Device::findActiveByToken($token));
    }

    public function test_regenerating_token_invalidates_the_old_one()
    {
        $this->actingAs($this->admin());
        [$device, $old] = Device::register($this->employee(), 'Dell');

        $new = $this->post(route('admin.devices.regenerate-token', $device))->getSession()->get('deviceToken');

        $this->assertNull(Device::findActiveByToken($old));
        $this->assertNotNull(Device::findActiveByToken($new));
    }

    public function test_admin_manages_networks()
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.networks.store'), ['name' => 'Office', 'ssid' => 'Office', 'bssid' => 'not-a-mac'])
            ->assertSessionHasErrors('bssid');

        $this->post(route('admin.networks.store'), ['name' => 'Office', 'ssid' => 'Office', 'bssid' => 'AA-BB-CC-DD-EE-FF', 'is_active' => true])
            ->assertSessionHasNoErrors();

        $this->assertSame('aa:bb:cc:dd:ee:ff', OfficeNetwork::first()->bssid);
    }

    public function test_monthly_views_cover_exactly_the_whole_month()
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00', 'Asia/Karachi'));

        $employee = $this->employee();
        foreach (['2026-10-31', '2026-11-01', '2026-11-30', '2026-12-01'] as $date) {
            Attendance::create(['user_id' => $employee->id, 'date' => $date, 'check_in_at' => "{$date} 04:00:00"]);
        }

        // First and last day are in, the neighbouring months are not.
        $this->actingAs($employee)->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p
            ->where('presentDays', 2)
            ->where('todayCheckIn', '09:00 AM'));

        $this->actingAs($this->admin())
            ->get(route('admin.attendance.index', ['month' => '2026-11']))
            ->assertInertia(fn (Assert $p) => $p
                ->has('records', 2)
                ->where('summary.0.present_days', 2));
    }

    public function test_attendance_report_filters_by_month_and_employee()
    {
        $a = $this->employee();
        $b = $this->employee();
        Attendance::create(['user_id' => $a->id, 'date' => '2026-10-05', 'check_in_at' => '2026-10-05 04:00:00', 'late_minutes' => 0]);
        Attendance::create(['user_id' => $a->id, 'date' => '2026-10-07', 'check_in_at' => '2026-10-07 04:30:00', 'late_minutes' => 30]);
        Attendance::create(['user_id' => $b->id, 'date' => '2026-10-06', 'check_in_at' => '2026-10-06 04:00:00']);
        Attendance::create(['user_id' => $a->id, 'date' => '2026-11-02', 'check_in_at' => '2026-11-02 04:00:00']);

        $this->actingAs($this->admin())
            ->get(route('admin.attendance.index', ['month' => '2026-10', 'user_id' => $a->id]))
            ->assertInertia(fn (Assert $p) => $p
                ->has('records', 2)
                ->where('records.0.check_in', '09:30 AM')
                ->where('records.0.late_minutes', 30)
                ->where('records.1.check_in', '09:00 AM')
                ->where('summary.0.present_days', 2)
                ->where('summary.0.late_days', 1));
    }
}
