<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    private OfficeNetwork $network;

    protected function setUp(): void
    {
        parent::setUp();

        $this->network = OfficeNetwork::create([
            'name' => 'Office',
            'ssid' => 'Office WiFi',
            'bssid' => 'AA-BB-CC-DD-EE-FF',
            'public_ip' => '203.0.113.10',
        ]);

        [, $this->token] = Device::register(User::factory()->create(), 'Laptop');
    }

    private function checkIn(array $body = [], ?string $token = null)
    {
        return $this->withToken($token ?? $this->token)->postJson('/api/attendance/check-in', $body + [
            'ssid' => 'Office WiFi',
            'bssid' => 'aa:bb:cc:dd:ee:ff',
        ]);
    }

    public function test_registered_device_on_office_wifi_checks_in()
    {
        $this->checkIn()->assertCreated()->assertJsonPath('message', 'Checked in.');

        $this->assertSame(1, Attendance::count());
        $this->assertNotNull(Device::first()->last_seen_at);
    }

    public function test_second_check_in_same_day_keeps_the_first_one()
    {
        $this->checkIn()->assertCreated();
        $first = Attendance::first()->check_in_at;

        $this->travel(2)->hours();

        $this->checkIn()->assertOk()->assertJsonPath('message', 'Already checked in today.');
        $this->assertSame(1, Attendance::count());
        $this->assertEquals($first, Attendance::first()->check_in_at);
    }

    public function test_invalid_token_is_rejected()
    {
        $this->checkIn([], 'wrong-token')->assertUnauthorized();
        $this->assertSame(0, Attendance::count());
    }

    public function test_inactive_device_is_rejected()
    {
        Device::query()->update(['is_active' => false]);

        $this->checkIn()->assertUnauthorized();
    }

    public function test_unknown_wifi_is_rejected()
    {
        $this->checkIn(['bssid' => '11:22:33:44:55:66'])->assertForbidden();
        $this->checkIn(['ssid' => 'Home WiFi'])->assertForbidden();
        $this->assertSame(0, Attendance::count());
    }

    public function test_public_ip_is_checked_when_enabled()
    {
        config(['attendance.check_public_ip' => true]);

        $this->checkIn()->assertForbidden(); // test requests come from 127.0.0.1

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);
        $this->checkIn()->assertCreated();
    }

    public function test_ssid_and_bssid_are_required()
    {
        $this->withToken($this->token)
            ->postJson('/api/attendance/check-in', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ssid', 'bssid']);
    }
}
