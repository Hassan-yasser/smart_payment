<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Models\User;
use App\Services\TokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JWTMiddleware
{
    
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $token = $request->bearerToken();
            abort_if(!$token, 401, __('messages.auth.missing_token'));
            $payload = app(TokenService::class)->decodeAccessToken($token);
            $user = User::query()->find($payload->sub);
            abort_if(!$user, 401, __('messages.auth.invalid_token'));
            $request->setUserResolver(fn () => $user);
        } catch (\Throwable $exception) {
            return ApiResponse::error('messages.auth.invalid_token', ['exception' => $exception->getMessage()], 401);
        }

        return $next($request);
    }
}
