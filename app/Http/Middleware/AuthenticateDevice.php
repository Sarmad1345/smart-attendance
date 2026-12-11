<?php

namespace App\Http\Middleware;

use App\Models\CheckInLog;
use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a laptop by its secret token: "Authorization: Bearer <token>".
 * The matched device is available as $request->attributes->get('device').
 */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $device = $token ? Device::findActiveByToken($token) : null;

        if (! $device) {
            // Still useful to see a bad token coming in, but only a few per address per hour,
            // so nobody can fill the database by sending junk.
            RateLimiter::attempt('bad-token-log:'.$request->ip(), 5, fn () => CheckInLog::record([
                'ssid' => Str::limit((string) $request->input('ssid'), 64, ''),
                'bssid' => Str::limit((string) $request->input('bssid'), 64, ''),
                'ip_address' => $request->ip(),
                'status' => 401,
                'result' => CheckInLog::INVALID_TOKEN,
                'message' => $token ? 'Token not found or device disabled.' : 'No token sent.',
            ]), 3600);

            return response()->json(['message' => 'Invalid or inactive device token.'], 401);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
