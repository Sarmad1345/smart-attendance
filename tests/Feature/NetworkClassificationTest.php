<?php

namespace Tests\Feature;

use App\Enums\NetworkType;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\CheckInLog;
use App\Models\Device;
use App\Models\OfficeNetwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class NetworkClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_office_backup_and_multiple_home_networks_for_one_employee(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $employee = User::factory()->create(['role' => Role::Employee]);

        // Primary office network strips user_id even if accidentally supplied
        $this->actingAs($admin)
            ->post(route('admin.networks.store'), [
                'name' => 'HQ Main',
                'type' => NetworkType::Office->value,
                'user_id' => $employee->id,
                'ssid' => 'OfficeHQ',
                'bssid' => 'AA-BB-CC-DD-EE-01',
                'public_ip' => '203.0.113.10',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.networks.store'), [
                'name' => 'Branch 2',
                'type' => NetworkType::OfficeSecondary->value,
                'ssid' => 'OfficeBranch2',
                'bssid' => 'aa:bb:cc:dd:ee:02',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.networks.store'), [
                'name' => 'LTE Backup',
                'type' => NetworkType::Backup->value,
                'ssid' => 'OfficeBackup',
                'bssid' => 'aa:bb:cc:dd:ee:03',
                'is_active' => true,
            ])
            ->assertRedirect();

        // Add two separate Home Wi-Fi rows for the same employee
        $this->actingAs($admin)
            ->post(route('admin.networks.store'), [
                'name' => 'Home 2.4G',
                'type' => NetworkType::Home->value,
                'user_id' => $employee->id,
                'ssid' => 'HomeNet',
                'bssid' => 'aa:bb:cc:dd:ee:11',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.networks.store'), [
                'name' => 'Home 5G',
                'type' => NetworkType::Home->value,
                'user_id' => $employee->id,
                'ssid' => 'HomeNet_5G',
                'bssid' => 'aa:bb:cc:dd:ee:12',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertNull(OfficeNetwork::where('name', 'HQ Main')->value('user_id'));
        $this->assertSame(2, OfficeNetwork::home()->where('user_id', $employee->id)->count());

        $this->actingAs($admin)
            ->get(route('admin.networks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/networks/Index')
                ->has('networks', 5)
                ->has('employees', 1)
                ->has('networkTypes', 4)
            );
    }

    public function test_agent_networks_endpoint_returns_active_office_and_employee_home_networks(): void
    {
        $ali = User::factory()->create(['role' => Role::Employee]);
        $sara = User::factory()->create(['role' => Role::Employee]);
        [, $aliToken] = Device::register($ali, 'Ali Laptop');

        OfficeNetwork::create([
            'name' => 'HQ',
            'type' => NetworkType::Office,
            'ssid' => 'OfficeHQ',
            'bssid' => 'aa:bb:cc:dd:ee:01',
            'is_active' => true,
        ]);

        OfficeNetwork::create([
            'name' => 'Backup',
            'type' => NetworkType::Backup,
            'ssid' => 'OfficeBackup',
            'bssid' => 'aa:bb:cc:dd:ee:02',
            'is_active' => true,
        ]);

        OfficeNetwork::create([
            'name' => 'Disabled Office',
            'type' => NetworkType::OfficeSecondary,
            'ssid' => 'OldOffice',
            'bssid' => 'aa:bb:cc:dd:ee:03',
            'is_active' => false,
        ]);

        OfficeNetwork::create([
            'name' => 'Ali Home 1',
            'type' => NetworkType::Home,
            'user_id' => $ali->id,
            'ssid' => 'AliHome',
            'bssid' => 'aa:bb:cc:dd:ee:11',
            'is_active' => true,
        ]);

        OfficeNetwork::create([
            'name' => 'Ali Home 2',
            'type' => NetworkType::Home,
            'user_id' => $ali->id,
            'ssid' => 'AliHotspot',
            'bssid' => 'aa:bb:cc:dd:ee:12',
            'is_active' => true,
        ]);

        OfficeNetwork::create([
            'name' => 'Global Home',
            'type' => NetworkType::Home,
            'user_id' => null,
            'ssid' => 'SharedHome',
            'bssid' => 'aa:bb:cc:dd:ee:13',
            'is_active' => true,
        ]);

        OfficeNetwork::create([
            'name' => 'Sara Home',
            'type' => NetworkType::Home,
            'user_id' => $sara->id,
            'ssid' => 'SaraHome',
            'bssid' => 'aa:bb:cc:dd:ee:14',
            'is_active' => true,
        ]);

        $this->getJson(route('api.agent.networks'))->assertUnauthorized();

        $response = $this->withToken($aliToken)
            ->getJson(route('api.agent.networks'))
            ->assertOk();

        $officeSsids = collect($response->json('office'))->pluck('ssid')->all();
        $homeSsids = collect($response->json('home'))->pluck('ssid')->all();

        $this->assertEqualsCanonicalizing(['OfficeHQ', 'OfficeBackup'], $officeSsids);
        $this->assertEqualsCanonicalizing(['AliHome', 'AliHotspot', 'SharedHome'], $homeSsids);
        $this->assertNotContains('SaraHome', $homeSsids);
        $this->assertNotContains('OldOffice', $officeSsids);
    }

    public function test_check_in_accepts_secondary_and_backup_networks_but_rejects_home_networks(): void
    {
        // A Friday morning, inside office hours.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 10:00', 'Asia/Karachi')->utc());

        config(['attendance.check_public_ip' => false]);

        $employee = User::factory()->create(['role' => Role::Employee]);
        [, $token] = Device::register($employee, 'Employee Laptop');

        OfficeNetwork::create([
            'name' => 'Ali Home',
            'type' => NetworkType::Home,
            'user_id' => $employee->id,
            'ssid' => 'AliHome',
            'bssid' => 'aa:bb:cc:dd:ee:11',
            'is_active' => true,
        ]);

        OfficeNetwork::create([
            'name' => 'Backup LTE',
            'type' => NetworkType::Backup,
            'ssid' => 'OfficeBackup',
            'bssid' => 'aa:bb:cc:dd:ee:03',
            'is_active' => true,
        ]);

        // Home Wi-Fi is rejected and logged as home_network
        $this->withToken($token)
            ->postJson(route('api.attendance.check-in'), [
                'ssid' => 'AliHome',
                'bssid' => 'AA:BB:CC:DD:EE:11',
            ])
            ->assertForbidden()
            ->assertJson(['result' => CheckInLog::HOME_NETWORK]);

        $this->assertSame(0, Attendance::count());
        $this->assertSame(CheckInLog::HOME_NETWORK, CheckInLog::firstOrFail()->result);

        // Backup Wi-Fi marks attendance
        $this->withToken($token)
            ->postJson(route('api.attendance.check-in'), [
                'ssid' => 'OfficeBackup',
                'bssid' => 'AA:BB:CC:DD:EE:03',
            ])
            ->assertCreated();

        $this->assertSame(1, Attendance::count());
    }
}
