<?php

namespace App\Contracts\Repositories;

use App\Models\OTP;

interface OTPRepositoryInterface
{
    public function create(array $data): OTP;
    public function latestByEmailAndPurpose(string $email, string $purpose): ?OTP;
    public function update(OTP $otp, array $data): OTP;
    public function deleteExpired(): int;
}
