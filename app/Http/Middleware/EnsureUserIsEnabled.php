<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()->is_enabled) {
            return response()->json(['message' => 'Tu cuenta está deshabilitada'], 401);
        }

        return $next($request);
    }
}
