<?php

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TokenService
{
    
    private function secret(): string
    {
        return hash('sha256', (string) env('JWT_SECRET', 'smartpay-secret-key-for-jwt'));
    }

    
    public function issueTokens(User $user): array
    {
        $refreshPlain = Str::random(80);
        $accessTtl = (int) env('JWT_ACCESS_TTL', 15);

        $accessToken = JWT::encode([
            'sub' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'type' => 'access',
            'ver' => $user->token_version,
            'jti' => (string) Str::uuid(),
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes($accessTtl)->timestamp,
        ], $this->secret(), 'HS256');

        RefreshToken::query()->create([
            'user_id' => $user->id,
            'token_hash' => Hash::make($refreshPlain),
            'expires_at' => now()->addDays((int) env('JWT_REFRESH_TTL_DAYS', 7)),
            'last_used_at' => now(),
        ]);

        return ['access_token' => $accessToken, 'refresh_token' => $refreshPlain, 'token_type' => 'Bearer', 'expires_in_minutes' => $accessTtl];
    }

    
    public function decodeAccessToken(string $token): object
    {
        return JWT::decode($token, new Key($this->secret(), 'HS256'));
    }

    
    public function revokeAllUserTokens(User $user): void
    {
        $user->increment('token_version');
        RefreshToken::query()->where('user_id', $user->id)->update(['revoked_at' => now()]);
    }

    
    public function refresh(string $refreshToken): array
    {
        $record = RefreshToken::query()->whereNull('revoked_at')->get()->first(fn ($item) => Hash::check($refreshToken, $item->token_hash));
        abort_if(!$record || $record->expires_at->isPast(), 401, __('messages.auth.invalid_refresh_token'));
        $record->update(['revoked_at' => now(), 'last_used_at' => now()]);
        return $this->issueTokens($record->user);
    }
}
