<?php

namespace Tests\Unit;

use App\Services\OTPService;
use Tests\TestCase;

class OTPServiceTest extends TestCase
{
    
    public function test_otp_service_resolves_from_container(): void
    {
        $this->assertSame(app(OTPService::class), app(OTPService::class));
    }
}
