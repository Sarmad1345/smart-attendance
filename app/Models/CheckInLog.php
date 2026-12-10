<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckInLog extends Model
{
    public const UPDATED_AT = null; // only created_at is kept

    // result values
    public const SUCCESS = 'success';

    public const ALREADY = 'already';

    public const INVALID_TOKEN = 'invalid_token';

    public const NOT_OFFICE_NETWORK = 'not_office_network';

    public const HOME_NETWORK = 'home_network';

    public const WRONG_IP = 'wrong_ip';

    public const OUTSIDE_HOURS = 'outside_hours';

    public const AGENT_ERROR = 'agent_error';

    public const VALIDATION_ERROR = 'validation_error';

    protected $fillable = [
        'user_id',
        'device_id',
        'ssid',
        'bssid',
        'ip_address',
        'status',
        'result',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
        ];
    }

    /**
     * Save one attempt. Logging must never break a check-in, so any failure
     * here (e.g. a column too short) is swallowed.
     */
    public static function record(array $attributes): void
    {
        try {
            static::create($attributes);
        } catch (\Throwable) {
            // ignore
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
