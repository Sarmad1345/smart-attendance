<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\CheckInLog;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class AgentErrorTest extends TestCase
{
    use RefreshDatabase;

    public function test_bad_tokens_cannot_fill_the_log(): void
    {
        for ($i = 0; $i < 40; $i++) {
            $this->withToken("junk-{$i}")->postJson('/api/attendance/check-in')->assertUnauthorized();
        }

        $this->assertSame(5, CheckInLog::count());
    }

    public function test_script_error_is_shown_to_the_admin_and_logged_once(): void
    {
        [$device, $token] = Device::register(User::factory()->create(['role' => Role::Employee]), 'Laptop');

        foreach (range(1, 3) as $i) {
            $this->withToken($token)->postJson('/api/agent/error', ['error' => 'Location is off.'])->assertOk();
        }

        $this->assertSame('Location is off.', $device->fresh()->agent_error);
        $this->assertSame(1, CheckInLog::where('result', CheckInLog::AGENT_ERROR)->count());

        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(route('admin.devices.index'))->assertOk();
    }
}
