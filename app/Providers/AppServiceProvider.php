<?php

namespace App\Providers;

use App\Models\Device;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Laptops in one office share a public IP, so the main limit is per device token.
        // The higher per-IP limit stops someone from trying many tokens.
        RateLimiter::for('check-in', fn (Request $request) => [
            Limit::perMinute(30)->by('device:'.Device::hashToken((string) $request->bearerToken())),
            Limit::perMinute(600)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('enroll-script', fn (Request $request) => Limit::perMinute(30)->by('ip:'.$request->ip()));
        RateLimiter::for('enroll-exchange', fn (Request $request) => Limit::perMinute(10)->by('ip:'.$request->ip()));
    }
}
