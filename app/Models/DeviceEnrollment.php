<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DeviceEnrollment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'device_id',
        'code',
        'expires_at',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function isUsable(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }

    /**
     * Issue a fresh single-use enrollment code for a device, invalidating any
     * previous unconsumed code for that same device.
     */
    public static function newCodeFor(Device $device): self
    {
        static::where('device_id', $device->id)
            ->whereNull('consumed_at')
            ->delete();

        do {
            $code = Str::upper(Str::random(10));
        } while (static::where('code', $code)->exists());

        return static::create([
            'device_id' => $device->id,
            'code' => $code,
            'expires_at' => now()->addMinutes((int) config('attendance.enroll_ttl_minutes', 15)),
        ]);
    }
}
