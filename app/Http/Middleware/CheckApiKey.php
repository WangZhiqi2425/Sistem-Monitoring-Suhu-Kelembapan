<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = config('sensor.api_key');

        if (! is_string($configuredKey) || $configuredKey === '') {
            return response()->json([
                'message' => 'Sensor API key is not configured.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $providedKey = $request->header('X-API-KEY');

        if (! is_string($providedKey) || ! hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'message' => 'Invalid or missing API key.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
