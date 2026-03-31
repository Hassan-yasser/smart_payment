<?php

namespace App\Repositories;

use App\Contracts\Repositories\OTPRepositoryInterface;
use App\Models\OTP;

class OTPRepository implements OTPRepositoryInterface
{
    
    public function create(array $data): OTP
    {
        return OTP::query()->create($data);
    }

    
    public function latestByEmailAndPurpose(string $email, string $purpose): ?OTP
    {
        return OTP::query()->where('email', $email)->where('purpose', $purpose)->latest()->first();
    }

    
    public function update(OTP $otp, array $data): OTP
    {
        $otp->update($data);
        return $otp->refresh();
    }

    
    public function deleteExpired(): int
    {
        return OTP::query()->where('expires_at', '<', now())->delete();
    }
}
