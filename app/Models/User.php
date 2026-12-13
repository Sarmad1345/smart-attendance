<?php

namespace App\Models;

use App\Enums\Role;
use Carbon\CarbonInterface;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     * `role` is intentionally not here, so a sign-up form can never make someone an admin.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'employee_code',
        'shift_start',
        'shift_end',
        'works_saturday',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'works_saturday' => 'boolean',
            'role' => Role::class,
        ];
    }

    /** Next free code in the EMP-001, EMP-002, ... series. */
    public static function nextEmployeeCode(): string
    {
        $highest = static::where('employee_code', 'like', 'EMP-%')
            ->pluck('employee_code')
            ->map(fn (string $code) => preg_match('/^EMP-(\d+)$/i', $code, $m) ? (int) $m[1] : 0)
            ->max();

        return sprintf('EMP-%03d', $highest + 1);
    }

    /** This employee's own start time, or the company's. */
    public function officeStart(): string
    {
        return $this->shift_start ?: config('attendance.office_start');
    }

    public function officeEnd(): string
    {
        return $this->shift_end ?: config('attendance.office_end');
    }

    public function worksOn(CarbonInterface $date): bool
    {
        if ($date->isSunday()) {
            return false;
        }

        return ! $date->isSaturday() || ($this->works_saturday ?? true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }
}
