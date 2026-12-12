<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    protected $fillable = ['user_id', 'start_date', 'end_date', 'note'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCovering(Builder $query, CarbonInterface $date): void
    {
        $day = $date->toDateString();

        $query->whereDate('start_date', '<=', $day)->whereDate('end_date', '>=', $day);
    }
}
