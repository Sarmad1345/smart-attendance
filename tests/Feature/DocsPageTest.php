<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class DocsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_for_guests_with_admin_contact(): void
    {
        config([
            'attendance.admin_contact' => [
                'name' => 'Sarmad',
                'email' => 'sarmadnadeem3445@gmail.com',
                'phone' => null,
                'whatsapp' => null,
                'note' => null,
            ],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('adminContact.email', 'sarmadnadeem3445@gmail.com')
            );
    }

    public function test_public_guests_can_view_docs_with_admin_contact_fallback(): void
    {
        $admin = User::factory()->create([
            'name' => 'Office Admin',
            'email' => 'it-admin@example.com',
            'role' => Role::Admin,
        ]);

        config([
            'app.url' => 'https://attendance.hostingersite.com/',
            'attendance.admin_contact' => [
                'name' => null,
                'email' => null,
                'phone' => '+92 300 1234567',
                'whatsapp' => null,
                'note' => 'Ping IT on Slack for a quick setup.',
            ],
        ]);

        $this->get(route('docs'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Docs')
                ->where('appUrl', 'https://attendance.hostingersite.com')
                ->where('isAuthenticated', false)
                ->where('isAdmin', false)
                ->has('devices', 0)
                ->where('adminContact.name', $admin->name)
                ->where('adminContact.email', $admin->email)
                ->where('adminContact.phone', '+92 300 1234567')
                ->where('adminContact.note', 'Ping IT on Slack for a quick setup.')
            );
    }

    public function test_login_page_receives_configured_admin_contact(): void
    {
        config([
            'attendance.admin_contact' => [
                'name' => 'IT Helpdesk',
                'email' => 'helpdesk@example.com',
                'phone' => null,
                'whatsapp' => '923001112233',
                'note' => null,
            ],
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/Login')
                ->where('adminContact.name', 'IT Helpdesk')
                ->where('adminContact.email', 'helpdesk@example.com')
                ->where('adminContact.whatsapp', '923001112233')
            );
    }

    public function test_employee_can_view_docs_page_with_their_devices_and_config(): void
    {
        config([
            'app.url' => 'https://attendance.hostingersite.com/',
            'attendance.office_start' => '09:00',
            'attendance.office_end' => '19:00',
            'attendance.grace_minutes' => 15,
            'attendance.enroll_ttl_minutes' => 15,
        ]);

        $employee = User::factory()->create(['role' => Role::Employee]);
        [$device] = Device::register($employee, 'ThinkPad X1');

        $this->actingAs($employee)
            ->get(route('docs'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Docs')
                ->where('appUrl', 'https://attendance.hostingersite.com')
                ->where('graceMinutes', 15)
                ->where('enrollTtlMinutes', 15)
                ->where('isAuthenticated', true)
                ->where('isAdmin', false)
                ->has('devices', 1, fn (Assert $d) => $d
                    ->where('id', $device->id)
                    ->where('name', 'ThinkPad X1')
                    ->where('is_active', true)
                    ->where('last_seen', null)
                )
            );
    }

    public function test_admin_can_view_docs_page(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($admin)
            ->get(route('docs'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Docs')
                ->where('isAuthenticated', true)
                ->where('isAdmin', true)
            );
    }
}
