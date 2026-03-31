<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TokenService;
use Tests\TestCase;

class ProfileFeatureTest extends TestCase
{
    
    public function test_authenticated_user_can_view_profile(): void
    {
        $user = User::query()->create(['name' => 'Profile User', 'email' => 'profile@example.com', 'password' => 'password123', 'role' => 'user']);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/profile')->assertOk();
    }
}
