<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;

class AttendanceDayTest extends TestCase
{
    use RefreshDatabase;

    private const WIFI = ['ssid' => 'Office', 'bssid' => 'aa:bb:cc:dd:ee:ff'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['attendance.office_start' => '10:00', 'attendance.office_end' => '19:00', 'attendance.early_minutes' => 60]);
        OfficeNetwork::create(['name' => 'Office', 'type' => 'office', 'is_active' => true] + self::WIFI);
    }

    /** 2026-12-11 is a Friday, 12 is Saturday, 13 is Sunday. */
    private function at(string $time): void
    {
        $this->travelTo(Carbon::parse($time, 'Asia/Karachi')->utc());
    }

    private function laptop(array $attributes = []): array
    {
        $user = User::factory()->create(['role' => Role::Employee] + $attributes);
        [, $token] = Device::register($user, 'Laptop');

        return [$user, $token];
    }

    public function test_check_in_only_during_office_time_and_working_days(): void
    {
        [, $token] = $this->laptop(['works_saturday' => false]);
        $try = function (string $time) use ($token) {
            $this->at($time);
            Attendance::query()->delete();

            return $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI)->status();
        };

        $this->assertSame(403, $try('2026-12-11 08:59'));
        $this->assertSame(201, $try('2026-12-11 09:00'));
        $this->assertSame(403, $try('2026-12-11 19:01'));
        $this->assertSame(403, $try('2026-12-12 10:00')); // Saturday off for this employee
        $this->assertSame(403, $try('2026-12-13 10:00')); // Sunday

        [, $other] = $this->laptop(['works_saturday' => true]);
        $this->at('2026-12-12 10:00');
        $this->withToken($other)->postJson('/api/attendance/check-in', self::WIFI)->assertCreated();
    }

    public function test_heartbeat_records_check_out_without_touching_check_in(): void
    {
        [$user, $token] = $this->laptop();
        $this->at('2026-12-11 10:00');
        $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI)->assertCreated();

        $this->at('2026-12-11 18:50');
        $this->withToken($token)->postJson('/api/attendance/heartbeat', self::WIFI)->assertJson(['checked_in_today' => true]);

        $this->at('2026-12-11 23:00');
        $row = $user->attendances()->firstOrFail();
        $this->assertSame('10:00', $row->check_in_at->timezone('Asia/Karachi')->format('H:i'));
        $this->assertSame(['check_out' => '06:50 PM', 'in_office' => false, 'early_minutes' => 10], $row->checkOutInfo());
    }

    public function test_admin_can_add_and_edit_attendance(): void
    {
        $this->at('2026-12-11 15:00');
        $admin = User::factory()->create(['role' => Role::Admin]);
        [$user] = $this->laptop();
        $data = ['user_id' => $user->id, 'date' => '2026-12-10', 'check_in' => '10:30', 'check_out' => '19:00', 'note' => 'Wi-Fi down'];

        $this->actingAs($admin)->post(route('admin.attendance.store'), $data)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.attendance.store'), $data)->assertSessionHasErrors('date');

        $row = $user->attendances()->firstOrFail();
        $this->assertSame([30, 'manual', $admin->id], [$row->late_minutes, $row->source, $row->edited_by]);

        $this->actingAs($admin)->put(route('admin.attendance.update', $row), ['check_in' => '10:00', 'check_out' => '09:00'])
            ->assertSessionHasErrors('check_out');
        $this->actingAs($admin)->put(route('admin.attendance.update', $row), ['check_in' => '10:00', 'check_out' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $row->fresh()->late_minutes);

        $this->actingAs($admin)->get(route('admin.attendance.index'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }
}
