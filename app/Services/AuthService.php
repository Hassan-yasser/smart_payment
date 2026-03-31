<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Support\ValidationRules;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthService
{
    public function __construct(private readonly UserRepositoryInterface $userRepository, private readonly TokenService $tokenService, private readonly OTPService $otpService)
    {
    }

    
    public function register(array $data): array
    {
        Validator::make($data, ValidationRules::registration(), [
            'email.unique' => __('messages.auth.email_already_exists'),
        ])->validate();
        $user = $this->userRepository->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'] ?? 'user',
            'is_active' => true,
            'balance' => 0,
        ]);
        $this->otpService->generateAndSend($user->email, 'password_reset');
        return ['user' => $user, 'tokens' => $this->tokenService->issueTokens($user)];
    }

    
    public function login(array $data): array
    {
        Validator::make($data, ValidationRules::login())->validate();
        $user = $this->userRepository->findByEmail($data['email']);
        abort_if(!$user || !Hash::check($data['password'], $user->password), 401, __('messages.auth.invalid_credentials'));
        abort_if(!$user->is_active, 403, __('messages.auth.inactive_account'));
        return ['user' => $user, 'tokens' => $this->tokenService->issueTokens($user)];
    }

    
    public function forgotPassword(string $email): void
    {
        $user = $this->userRepository->findByEmail($email);
        abort_if(!$user, 404, __('messages.auth.user_not_found'));
        $this->otpService->generateAndSend($email, 'password_reset');
    }

    
    public function resetPassword(array $data): void
    {
        $isValid = $this->otpService->verify($data['email'], 'password_reset', $data['code']);
        abort_if(!$isValid, 422, __('messages.otp.invalid'));
        $user = $this->userRepository->findByEmail($data['email']);
        abort_if(!$user, 404, __('messages.auth.user_not_found'));
        $this->userRepository->update($user, ['password' => $data['password']]);
        $this->tokenService->revokeAllUserTokens($user);
    }

    
    public function refreshToken(string $refreshToken): array
    {
        return $this->tokenService->refresh($refreshToken);
    }

    
    public function logout(User $user): void
    {
        $this->tokenService->revokeAllUserTokens($user);
    }
}
