<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Device extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'is_active',
        'last_seen_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
            'agent_error_at' => 'datetime',
        ];
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Create a device for a user and return [device, plainToken].
     * The plain token is only available here; only its hash is stored.
     *
     * @return array{0: Device, 1: string}
     */
    public static function register(User $user, string $name): array
    {
        $plainToken = Str::random(48);

        $device = new static(['user_id' => $user->id, 'name' => $name]);
        $device->token_hash = static::hashToken($plainToken);
        $device->save();

        return [$device, $plainToken];
    }

    public static function findActiveByToken(string $plainToken): ?self
    {
        return static::query()
            ->where('token_hash', static::hashToken($plainToken))
            ->where('is_active', true)
            ->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(DeviceEnrollment::class);
    }
}
