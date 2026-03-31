<?php

namespace App\Services;

use App\Adapters\MailAdapterInterface;
use App\Contracts\Repositories\OTPRepositoryInterface;
use App\Mail\OtpMail;
use App\Models\OTP;
use Illuminate\Support\Facades\Hash;

class OTPService
{
    public function __construct(private readonly OTPRepositoryInterface $otpRepository, private readonly MailAdapterInterface $mailAdapter)
    {
    }

    
    public function generateAndSend(string $email, string $purpose): OTP
    {
        $latest = $this->otpRepository->latestByEmailAndPurpose($email, $purpose);
        $resendSeconds = (int) env('OTP_RESEND_SECONDS', 30);

        if ($latest && $latest->last_sent_at && $latest->last_sent_at->diffInSeconds(now()) < $resendSeconds) {
            abort(429, __('messages.otp.wait_before_resend'));
        }

        $code = (string) random_int(100000, 999999);
        $otp = $this->otpRepository->create([
            'email' => $email,
            'purpose' => $purpose,
            'code' => Hash::make($code),
            'expires_at' => now()->addSeconds((int) env('OTP_EXPIRY_SECONDS', 120)),
            'last_sent_at' => now(),
            'resend_available_at' => now()->addSeconds($resendSeconds),
            'attempts' => 0,
        ]);

        $this->mailAdapter->send($email, OtpMail::class, ['otpCode' => $code, 'purpose' => $purpose]);
        return $otp;
    }

    
    public function verify(string $email, string $purpose, string $code): bool
    {
        $otp = $this->otpRepository->latestByEmailAndPurpose($email, $purpose);
        abort_if(!$otp, 404, __('messages.otp.not_found'));
        abort_if($otp->expires_at->isPast(), 422, __('messages.otp.expired'));
        abort_if($otp->attempts >= (int) env('OTP_MAX_ATTEMPTS', 5), 429, __('messages.otp.too_many_attempts'));
        $this->otpRepository->update($otp, ['attempts' => $otp->attempts + 1]);
        if (!Hash::check($code, $otp->code)) {
            return false;
        }
        $this->otpRepository->update($otp, ['verified_at' => now(), 'consumed_at' => now()]);
        return true;
    }

    
    public function resend(string $email, string $purpose): OTP
    {
        return $this->generateAndSend($email, $purpose);
    }

    
    public function cleanExpired(): int
    {
        return $this->otpRepository->deleteExpired();
    }
}
