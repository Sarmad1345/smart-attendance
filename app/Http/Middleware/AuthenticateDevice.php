<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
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
            return response()->json(['message' => 'Invalid or inactive device token.'], 401);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
