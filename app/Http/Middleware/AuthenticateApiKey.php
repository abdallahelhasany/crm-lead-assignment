<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken() ?: $request->header('X-Api-Key');

        if (! is_string($plain) || $plain === '') {
            return response()->json(['message' => 'Send an API key as a Bearer token or in the X-Api-Key header.'], 401);
        }

        $key = ApiKey::findByPlaintext($plain);

        if ($key === null) {
            return response()->json(['message' => 'That API key is not valid.'], 401);
        }

        $key->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_key', $key);

        return $next($request);
    }
}
