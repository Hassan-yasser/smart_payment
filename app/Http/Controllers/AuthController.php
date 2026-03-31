<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    
    public function register(Request $request): JsonResponse
    {
        $result = $this->authService->register($request->all());
        return ApiResponse::success('messages.auth.registered', ['user' => new UserResource($result['user']), 'tokens' => $result['tokens']], 201);
    }

    
    public function login(Request $request): JsonResponse
    {
        $result = $this->authService->login($request->all());
        return ApiResponse::success('messages.auth.logged_in', ['user' => new UserResource($result['user']), 'tokens' => $result['tokens']]);
    }

    
    public function forgotPassword(Request $request): JsonResponse
    {
        $this->authService->forgotPassword((string) $request->string('email'));
        return ApiResponse::success('messages.otp.sent');
    }

    
    public function resetPassword(Request $request): JsonResponse
    {
        $this->authService->resetPassword($request->all());
        return ApiResponse::success('messages.auth.password_reset');
    }

    
    public function refresh(Request $request): JsonResponse
    {
        return ApiResponse::success('messages.auth.token_refreshed', $this->authService->refreshToken((string) $request->string('refresh_token')));
    }

    
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());
        return ApiResponse::success('messages.auth.logged_out');
    }
}
