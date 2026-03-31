<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Services\TokenService;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
    
    public function test_admin_can_list_users(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin List',
            'email' => 'admin-list@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        User::query()->create([
            'name' => 'Normal User',
            'email' => 'normal-user@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $token = app(TokenService::class)->issueTokens($admin)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    
    public function test_admin_can_toggle_user_status(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Toggle',
            'email' => 'admin-toggle@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $user = User::query()->create([
            'name' => 'Target User',
            'email' => 'target-user@example.com',
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ]);

        $token = app(TokenService::class)->issueTokens($admin)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/admin/users/'.$user->id.'/status', ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    
    public function test_admin_can_view_refund_queue(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Refund',
            'email' => 'admin-refund@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $user = User::query()->create([
            'name' => 'Refund Queue User',
            'email' => 'refund-queue-user@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $shipment = Shipment::query()->create([
            'user_id' => $user->id,
            'title' => 'Refund Queue Shipment',
            'destination_address' => 'Cairo',
            'weight' => 1,
            'cost' => 100,
            'status' => 'processing',
            'tracking_number' => 'TRK-ADMIN-001',
            'estimated_delivery_date' => now()->addDays(2),
        ]);

        Payment::query()->create([
            'user_id' => $user->id,
            'shipment_id' => $shipment->id,
            'method' => 'wallet',
            'amount' => 100,
            'discount_percentage' => 0,
            'final_amount' => 100,
            'refund_amount' => 100,
            'status' => 'completed',
            'refund_status' => 'requested',
            'gateway_status' => 'wallet_approved',
            'reference' => 'PAY-ADMIN-QUEUE-001',
            'invoice_number' => 'INV-ADMIN-QUEUE-001',
            'refund_reason' => 'Need review',
            'refund_requested_at' => now(),
            'paid_at' => now(),
        ]);

        $token = app(TokenService::class)->issueTokens($admin)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/refund-queue')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
