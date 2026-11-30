<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Carbon\Carbon;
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

    public function test_check_in_before_office_start_is_on_time()
    {
        $this->travelTo(Carbon::parse('2026-11-24 08:55', 'Asia/Karachi'));

        $this->checkIn()->assertCreated()->assertJsonPath('late_minutes', 0);
    }

    public function test_check_in_after_office_start_is_late()
    {
        $this->travelTo(Carbon::parse('2026-11-24 09:20:40', 'Asia/Karachi'));

        $this->checkIn()->assertCreated()->assertJsonPath('late_minutes', 20);
        $this->assertSame(20, Attendance::first()->late_minutes);
    }

    public function test_grace_period_counts_as_on_time()
    {
        config(['attendance.grace_minutes' => 10]);

        $this->assertSame(0, Attendance::lateMinutesFor(Carbon::parse('2026-11-24 09:10', 'Asia/Karachi')));
        $this->assertSame(11, Attendance::lateMinutesFor(Carbon::parse('2026-11-24 09:11', 'Asia/Karachi')));
        // Stored times are UTC: 04:45 UTC = 09:45 in Karachi.
        $this->assertSame(45, Attendance::lateMinutesFor(Carbon::parse('2026-11-24 04:45', 'UTC')));
    }

    public function test_rate_limit_is_per_device_not_per_office()
    {
        [, $other] = Device::register(User::factory()->create(), 'Other laptop');

        for ($i = 0; $i < 30; $i++) {
            $this->checkIn()->assertSuccessful();
        }
        $this->checkIn()->assertTooManyRequests();

        // Same IP address (same office connection), different laptop.
        $this->checkIn([], $other)->assertCreated();
    }

    public function test_guessing_tokens_from_one_ip_is_limited()
    {
        for ($i = 0; $i < 600; $i++) {
            $this->checkIn([], "guess-{$i}")->assertUnauthorized();
        }

        $this->checkIn([], 'guess-600')->assertTooManyRequests();
    }

    public function test_ssid_and_bssid_are_required()
    {
        $this->withToken($this->token)
            ->postJson('/api/attendance/check-in', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ssid', 'bssid']);
    }
}
