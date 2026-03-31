<?php

namespace App\Console\Commands;

use App\Services\OTPService;
use Illuminate\Console\Command;

class CleanExpiredOtpsCommand extends Command
{
    protected $signature = 'smartpay:clean-expired-otps';
    protected $description = 'Delete expired OTP records';

    
    public function handle(OTPService $otpService): int
    {
        $this->info('Deleted '.$otpService->cleanExpired().' expired OTP records.');
        return self::SUCCESS;
    }
}
