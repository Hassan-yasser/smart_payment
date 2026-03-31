<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthFeatureTest extends TestCase
{
    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()->assertJsonPath('success', true);
    }

    public function test_register_with_existing_email_returns_validation_error(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'First User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->postJson('/api/auth/register', [
            'name' => 'Second User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'البيانات المرسلة غير صحيحة.')
            ->assertJsonPath('errors.email', 'هذا البريد الإلكتروني مسجل بالفعل.');
    }

    public function test_login_with_wrong_credentials_returns_clear_message(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'wrong@example.com',
            'password' => 'password123',
        ])->assertStatus(401)
            ->assertJsonPath('message', 'wrong credentials')
            ->assertJsonPath('success', false);
    }
}
