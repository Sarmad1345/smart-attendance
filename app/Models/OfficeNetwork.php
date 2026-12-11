<?php

namespace App\Models;

use App\Enums\NetworkType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeNetwork extends Model
{
    protected $fillable = [
        'name',
        'type',
        'user_id',
        'ssid',
        'bssid',
        'public_ip',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => NetworkType::class,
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOffice(Builder $query): void
    {
        $query->where('type', '!=', NetworkType::Home->value);
    }

    public function scopeHome(Builder $query): void
    {
        $query->where('type', NetworkType::Home->value);
    }

    public function scopeMatching(Builder $query, string $ssid, string $bssid): void
    {
        $query->where('ssid', $ssid)->where('bssid', static::normalizeBssid($bssid));
    }

    public function scopeForUser(Builder $query, int $userId): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('user_id')->orWhere('user_id', $userId));
    }
}
