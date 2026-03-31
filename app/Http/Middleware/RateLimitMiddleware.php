<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimitMiddleware
{
    
    public function handle(Request $request, Closure $next, int $maxAttempts = 5, int $decaySeconds = 60): Response
    {
        $key = sha1($request->ip().'|'.$request->path());
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return ApiResponse::error('messages.general.too_many_requests', null, 429);
        }
        RateLimiter::hit($key, $decaySeconds);
        return $next($request);
    }
}
