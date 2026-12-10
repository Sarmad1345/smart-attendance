<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class AttendanceRestoreTest extends TestCase
{
    use RefreshDatabase;

    private const WIFI = ['ssid' => 'Office', 'bssid' => 'aa:bb:cc:dd:ee:ff'];

    private function device(): string
    {
        OfficeNetwork::create(['name' => 'Office', 'type' => 'office', 'is_active' => true] + self::WIFI);
        [, $token] = Device::register(User::factory()->create(['role' => Role::Employee]), 'Laptop');

        return $token;
    }

    public function test_deleted_attendance_is_restored_with_the_original_time(): void
    {
        config(['attendance.office_start' => '09:00']);
        $this->travelTo(now('Asia/Karachi')->setTime(9, 0)->utc());
        $token = $this->device();

        $receipt = $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI)->assertCreated()->json('receipt');
        $this->withToken($token)->getJson('/api/agent/networks')->assertJson(['checked_in_today' => true]);

        Attendance::query()->delete();
        $this->travel(2)->hours();
        $this->withToken($token)->getJson('/api/agent/networks')->assertJson(['checked_in_today' => false]);

        $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI + ['receipt' => $receipt])
            ->assertCreated()
            ->assertJson(['late_minutes' => 0]);
    }

    public function test_edited_or_old_receipt_is_ignored(): void
    {
        config(['attendance.office_start' => '09:00']);
        $this->travelTo(now('Asia/Karachi')->setTime(9, 0)->utc());
        $token = $this->device();
        $receipt = $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI)->json('receipt');
        Attendance::query()->delete();
        $this->travel(2)->hours();

        $forged = (now()->subHours(3)->getTimestamp()).'.'.explode('.', $receipt)[1];
        $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI + ['receipt' => $forged])
            ->assertJson(['late_minutes' => 120]);

        Attendance::query()->delete();
        $this->travel(1)->days();
        $this->withToken($token)->postJson('/api/attendance/check-in', self::WIFI + ['receipt' => $receipt])
            ->assertJson(['late_minutes' => 120]);
    }
}
