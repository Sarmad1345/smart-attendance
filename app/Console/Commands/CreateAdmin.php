<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {--name= : Full name}
                            {--email= : Email used to log in}';

    protected $description = 'Create an admin account (asks for the password, so it never ends up in shell history)';

    public function handle(): int
    {
        $data = [
            'name' => trim((string) ($this->option('name') ?? $this->ask('Full name'))),
            'email' => strtolower(trim((string) ($this->option('email') ?? $this->ask('Email')))),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Repeat password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'email.unique' => 'An account with this email already exists. Nothing was changed.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = new User($validator->safe()->only(['name', 'email', 'password']));
        $admin->forceFill(['role' => Role::Admin, 'email_verified_at' => now()])->save();

        $this->info("Admin {$admin->email} created.");

        return self::SUCCESS;
    }
}
