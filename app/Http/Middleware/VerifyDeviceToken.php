<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyDeviceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('smartdtr.device_token', '');
        if ($expected === '') {
            return response()->json(['error' => 'Device API is not configured.'], 503);
        }

        $provided = (string) (
            $request->header('X-Device-Token')
            ?? $request->bearerToken()
            ?? $request->query('device_token')
            ?? ''
        );

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthorized device.'], 401);
        }

        return $next($request);
    }
}
