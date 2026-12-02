<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_who_can_log_in_and_open_admin_pages()
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Full name', 'Office Admin')
            ->expectsQuestion('Email', 'Boss@Example.com')
            ->expectsQuestion('Password', 'secret-pass-1')
            ->expectsQuestion('Repeat password', 'secret-pass-1')
            ->assertSuccessful();

        $this->assertSame(Role::Admin, User::where('email', 'boss@example.com')->firstOrFail()->role);

        $this->post(route('login'), ['email' => 'boss@example.com', 'password' => 'secret-pass-1']);
        $this->assertAuthenticated();
        $this->get(route('admin.employees.index'))->assertOk();
    }

    public function test_name_and_email_can_be_options()
    {
        $this->artisan('admin:create', ['--name' => 'Office Admin', '--email' => 'boss@example.com'])
            ->expectsQuestion('Password', 'secret-pass-1')
            ->expectsQuestion('Repeat password', 'secret-pass-1')
            ->assertSuccessful();

        $this->assertTrue(User::firstOrFail()->isAdmin());
    }

    public function test_it_does_not_promote_an_existing_account()
    {
        $employee = User::factory()->create(['email' => 'ali@example.com']);

        $this->artisan('admin:create', ['--name' => 'Ali', '--email' => 'ali@example.com'])
            ->expectsQuestion('Password', 'secret-pass-1')
            ->expectsQuestion('Repeat password', 'secret-pass-1')
            ->assertFailed();

        $this->assertSame(Role::Employee, $employee->fresh()->role);
        $this->assertSame(1, User::count());
    }

    public function test_bad_passwords_are_refused()
    {
        foreach ([['short', 'short'], ['secret-pass-1', 'different-pass'], [null, null]] as [$password, $repeat]) {
            $this->artisan('admin:create', ['--name' => 'Office Admin', '--email' => 'boss@example.com'])
                ->expectsQuestion('Password', $password)
                ->expectsQuestion('Repeat password', $repeat)
                ->assertFailed();
        }

        $this->assertSame(0, User::count());
    }
}
