<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class OfficeNetwork extends Model
{
    protected $fillable = [
        'name',
        'ssid',
        'bssid',
        'public_ip',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Store BSSIDs in one format (lowercase, colons) so matching is reliable. */
    protected function bssid(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : static::normalizeBssid($value),
        );
    }

    public static function normalizeBssid(string $bssid): string
    {
        return strtolower(str_replace('-', ':', trim($bssid)));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
