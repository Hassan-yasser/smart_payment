<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class OTPFeatureTest extends TestCase
{
    public function test_user_can_request_password_reset_otp(): void
    {
        User::query()->create(['name' => 'User', 'email' => 'otp@example.com', 'password' => 'password123', 'role' => 'user']);
        $this->postJson('/api/auth/forgot-password', ['email' => 'otp@example.com'])->assertOk();
    }
}
