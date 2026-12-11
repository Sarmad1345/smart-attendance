<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceEnrollment;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class DeviceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => Role::Admin]);
    }

    private function createEmployeeDevice(bool $active = true): array
    {
        $employee = User::factory()->create(['role' => Role::Employee]);
        [$device, $plainToken] = Device::register($employee, 'Dell Latitude 5420');

        if (! $active) {
            $device->update(['is_active' => false]);
        }

        return [$employee, $device, $plainToken];
    }

    public function test_registering_a_device_shows_the_install_command(): void
    {
        $employee = User::factory()->create(['role' => Role::Employee]);

        $this->actingAs($this->createAdmin())
            ->post(route('admin.devices.store'), ['user_id' => $employee->id, 'name' => 'ThinkPad'])
            ->assertRedirect()
            ->assertSessionHas('installCommand')
            ->assertSessionMissing('deviceToken');
    }

    public function test_employee_code_is_generated_when_left_empty(): void
    {
        $admin = $this->createAdmin();
        User::factory()->create(['role' => Role::Employee, 'employee_code' => 'EMP-007']);
        $form = fn (string $email, string $code) => ['name' => 'A', 'email' => $email, 'employee_code' => $code, 'password' => 'secret-pass-123'];

        $this->actingAs($admin)->post(route('admin.employees.store'), $form('auto@example.com', ''))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.employees.store'), $form('own@example.com', 'HR-1'))->assertSessionHasNoErrors();

        $this->assertSame('EMP-008', User::where('email', 'auto@example.com')->value('employee_code'));
        $this->assertSame('HR-1', User::where('email', 'own@example.com')->value('employee_code'));
    }

    public function test_admin_can_generate_one_line_install_command_and_previous_unused_code_is_replaced(): void
    {
        config(['app.url' => 'https://attendance.example.com/']);
        $admin = $this->createAdmin();
        [, $device] = $this->createEmployeeDevice();

        $this->actingAs($admin)
            ->post(route('admin.devices.enrollment', $device))
            ->assertRedirect()
            ->assertSessionHas('installCommand', function (string $cmd) use ($device) {
                $enrollment = DeviceEnrollment::where('device_id', $device->id)->first();

                return $enrollment !== null
                    && $cmd === 'irm https://attendance.example.com/enroll/'.$enrollment->code.' | iex';
            });

        $firstCode = DeviceEnrollment::where('device_id', $device->id)->value('code');

        $this->actingAs($admin)
            ->post(route('admin.devices.enrollment', $device))
            ->assertRedirect();

        $enrollments = DeviceEnrollment::where('device_id', $device->id)->get();
        $this->assertCount(1, $enrollments);
        $this->assertNotSame($firstCode, $enrollments->first()->code);
    }

    public function test_non_admin_cannot_generate_install_command(): void
    {
        [$employee, $device] = $this->createEmployeeDevice();

        $this->actingAs($employee)
            ->post(route('admin.devices.enrollment', $device))
            ->assertForbidden();

        $this->assertSame(0, DeviceEnrollment::count());
    }

    public function test_enroll_script_endpoint_returns_bootstrapper_without_consuming_code(): void
    {
        config(['app.url' => 'https://attendance.example.com']);
        [, $device] = $this->createEmployeeDevice();
        $enrollment = DeviceEnrollment::newCodeFor($device);

        $response = $this->get(route('enroll.script', $enrollment->code));

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee("base = 'https://attendance.example.com'", false);
        $response->assertSee("code = '{$enrollment->code}'", false);
        $response->assertSee('/api/enroll', false);
        $response->assertSee('/agent/checkin.ps1', false);
        $response->assertSee('/agent/install.ps1', false);

        $this->assertNull($enrollment->fresh()->consumed_at);
    }

    public function test_enroll_script_endpoint_returns_powershell_error_for_invalid_or_expired_code(): void
    {
        [, $device] = $this->createEmployeeDevice();
        $expired = DeviceEnrollment::create([
            'device_id' => $device->id,
            'code' => 'EXPIRED123',
            'expires_at' => now()->subMinute(),
        ]);

        foreach (['DOESNOTEXIST', $expired->code] as $code) {
            $response = $this->get(route('enroll.script', $code));
            $response->assertOk();
            $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
            $response->assertSee('This install link is invalid or has expired.', false);
        }
    }

    public function test_public_agent_scripts_are_served_as_plain_text(): void
    {
        $install = $this->get(route('agent.install'));
        $install->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $install->headers->get('Content-Type'));
        $this->assertSame(file_get_contents(base_path('agent/windows/install.ps1')), $install->getContent());

        $checkin = $this->get(route('agent.checkin'));
        $checkin->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $checkin->headers->get('Content-Type'));
        $this->assertSame(file_get_contents(base_path('agent/windows/checkin.ps1')), $checkin->getContent());
    }

    public function test_enroll_exchange_rotates_token_marks_consumed_and_invalidates_old_token(): void
    {
        // A Friday morning, inside office hours.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 10:00', 'Asia/Karachi')->utc());

        config(['app.url' => 'https://attendance.example.com', 'attendance.check_public_ip' => false]);
        [, $device, $oldToken] = $this->createEmployeeDevice();
        OfficeNetwork::create([
            'name' => 'HQ',
            'ssid' => 'OfficeWiFi',
            'bssid' => 'AA:BB:CC:DD:EE:FF',
            'public_ip' => '203.0.113.10',
            'is_active' => true,
        ]);

        $enrollment = DeviceEnrollment::newCodeFor($device);

        $response = $this->postJson(route('api.enroll'), ['code' => $enrollment->code]);

        $response->assertOk()
            ->assertJsonStructure(['server_url', 'token'])
            ->assertJson(['server_url' => 'https://attendance.example.com']);

        $newToken = $response->json('token');
        $this->assertNotSame($oldToken, $newToken);
        $this->assertNotNull($enrollment->fresh()->consumed_at);

        // Old token is rejected
        $this->withToken($oldToken)
            ->postJson(route('api.attendance.check-in'), ['ssid' => 'OfficeWiFi', 'bssid' => 'AA:BB:CC:DD:EE:FF'])
            ->assertUnauthorized();

        // New token works
        $this->withToken($newToken)
            ->postJson(route('api.attendance.check-in'), ['ssid' => 'OfficeWiFi', 'bssid' => 'AA:BB:CC:DD:EE:FF'])
            ->assertCreated();

        // Reusing the same enrollment code fails with 410
        $this->postJson(route('api.enroll'), ['code' => $enrollment->code])
            ->assertStatus(410);
    }

    public function test_enroll_exchange_returns_410_for_expired_or_unknown_code(): void
    {
        [, $device] = $this->createEmployeeDevice();
        $expired = DeviceEnrollment::create([
            'device_id' => $device->id,
            'code' => 'EXPIRED999',
            'expires_at' => now()->subMinute(),
        ]);

        $this->postJson(route('api.enroll'), ['code' => $expired->code])->assertStatus(410);
        $this->postJson(route('api.enroll'), ['code' => 'UNKNOWN123'])->assertStatus(410);
    }

    public function test_enroll_exchange_returns_403_for_disabled_device(): void
    {
        [, $device, $oldToken] = $this->createEmployeeDevice(active: false);
        $enrollment = DeviceEnrollment::newCodeFor($device);

        $this->postJson(route('api.enroll'), ['code' => $enrollment->code])
            ->assertForbidden();

        $this->assertNull($enrollment->fresh()->consumed_at);
        $this->assertSame(Device::hashToken($oldToken), $device->fresh()->token_hash);
    }
}
