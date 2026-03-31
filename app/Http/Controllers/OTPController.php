<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Services\OTPService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OTPController extends Controller
{
    public function __construct(private readonly OTPService $otpService)
    {
    }

    
    public function verify(Request $request): JsonResponse
    {
        $valid = $this->otpService->verify((string) $request->string('email'), (string) $request->string('purpose'), (string) $request->string('code'));
        return $valid ? ApiResponse::success('messages.otp.verified') : ApiResponse::error('messages.otp.invalid');
    }

    
    public function resend(Request $request): JsonResponse
    {
        $this->otpService->resend((string) $request->string('email'), (string) $request->string('purpose'));
        return ApiResponse::success('messages.otp.resent');
    }
}
