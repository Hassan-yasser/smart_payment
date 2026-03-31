<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TokenService;
use Tests\TestCase;

class TokenRefreshFeatureTest extends TestCase
{
    public function test_refresh_token_endpoint_returns_new_tokens(): void
    {
        $user = User::query()->create(['name' => 'Refresh User', 'email' => 'refresh@example.com', 'password' => 'password123', 'role' => 'user']);
        $tokens = app(TokenService::class)->issueTokens($user);
        $this->postJson('/api/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertOk();
    }
}
