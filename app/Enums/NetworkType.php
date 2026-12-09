<?php

namespace App\Enums;

enum NetworkType: string
{
    case Office = 'office';
    case OfficeSecondary = 'office_secondary';
    case Backup = 'backup';
    case Home = 'home';

    public function label(): string
    {
        return match ($this) {
            self::Office => 'Primary Office',
            self::OfficeSecondary => '2nd Office',
            self::Backup => 'Backup Wi-Fi',
            self::Home => 'Home Wi-Fi',
        };
    }

    public function isOffice(): bool
    {
        return $this !== self::Home;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $type) => [
            'value' => $type->value,
            'label' => $type->label(),
        ], self::cases());
    }
}
