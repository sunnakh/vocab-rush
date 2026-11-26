<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every guest a random, long-lived token. Guest runs and analytics are recorded against it.
 */
class EnsureGuestToken
{
    public const COOKIE = 'guest_token';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null) {
            return $next($request);
        }

        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            Cookie::queue(self::COOKIE, $token, 60 * 24 * 365 * 5);
        }

        $request->attributes->set(self::COOKIE, $token);

        return $next($request);
    }
}
