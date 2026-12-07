<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

class AdminContact
{
    /**
     * Resolve admin contact details from config/env, falling back to the
     * primary admin user's name and email so contact info works out of the box.
     *
     * @return array{name: string|null, email: string|null, phone: string|null, whatsapp: string|null, note: string|null}
     */
    public static function resolve(): array
    {
        $configured = config('attendance.admin_contact', []);
        $name = self::blankToNull($configured['name'] ?? null);
        $email = self::blankToNull($configured['email'] ?? null);
        $phone = self::blankToNull($configured['phone'] ?? null);
        $whatsapp = self::blankToNull($configured['whatsapp'] ?? null);
        $note = self::blankToNull($configured['note'] ?? null);

        if ($email === null) {
            try {
                $admin = User::query()
                    ->where('role', Role::Admin)
                    ->orderBy('id')
                    ->first(['name', 'email']);

                if ($admin) {
                    $name ??= $admin->name;
                    $email = $admin->email;
                }
            } catch (\Throwable) {
                // Keep null fallbacks if database is unavailable.
            }
        }

        return [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'whatsapp' => $whatsapp,
            'note' => $note,
        ];
    }

    private static function blankToNull(mixed $value): ?string
    {
        $trimmed = is_string($value) ? trim($value) : '';

        return $trimmed !== '' ? $trimmed : null;
    }
}
