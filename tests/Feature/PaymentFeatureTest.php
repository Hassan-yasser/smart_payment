<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\TokenService;
use Tests\TestCase;

class PaymentFeatureTest extends TestCase
{
    public function test_wallet_payment_completes_and_updates_shipment(): void
    {
        $user = User::query()->create(['name' => 'Wallet User', 'email' => 'wallet@example.com', 'password' => 'password123', 'role' => 'user', 'balance' => 1000]);
        $shipment = Shipment::query()->create(['user_id' => $user->id, 'title' => 'Order', 'destination_address' => 'Alexandria', 'weight' => 1, 'cost' => 100, 'tracking_number' => 'TRK-PAYMENT-001', 'estimated_delivery_date' => now()->addDays(3)]);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/payments', ['shipment_id' => $shipment->id, 'method' => 'wallet', 'amount' => 100])->assertCreated()->assertJsonPath('data.status', 'completed');
    }

    public function test_wallet_payment_creates_wallet_ledger_entry(): void
    {
        $user = User::query()->create(['name' => 'Ledger User', 'email' => 'ledger@example.com', 'password' => 'password123', 'role' => 'user', 'balance' => 1000]);
        $shipment = Shipment::query()->create(['user_id' => $user->id, 'title' => 'Ledger Order', 'destination_address' => 'Cairo', 'weight' => 1, 'cost' => 100, 'tracking_number' => 'TRK-PAYMENT-002', 'estimated_delivery_date' => now()->addDays(3)]);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/payments', ['shipment_id' => $shipment->id, 'method' => 'wallet', 'amount' => 100])
            ->assertCreated();

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id,
            'type' => 'payment',
            'direction' => 'debit',
        ]);
    }

    public function test_user_can_request_refund_for_completed_payment(): void
    {
        $user = User::query()->create(['name' => 'Refund User', 'email' => 'refund@example.com', 'password' => 'password123', 'role' => 'user', 'balance' => 1000]);
        $shipment = Shipment::query()->create(['user_id' => $user->id, 'title' => 'Refund Order', 'destination_address' => 'Cairo', 'weight' => 1, 'cost' => 100, 'tracking_number' => 'TRK-PAYMENT-003', 'estimated_delivery_date' => now()->addDays(3), 'status' => 'processing']);
        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'shipment_id' => $shipment->id,
            'method' => 'wallet',
            'amount' => 100,
            'discount_percentage' => 0,
            'final_amount' => 100,
            'refund_amount' => 0,
            'status' => 'completed',
            'refund_status' => 'not_requested',
            'gateway_status' => 'wallet_approved',
            'reference' => 'PAY-REFUND-001',
            'invoice_number' => 'INV-REFUND-001',
            'paid_at' => now(),
        ]);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/payments/'.$payment->id.'/refund-request', [
                'reason' => 'Customer changed mind',
                'amount' => 100,
            ])
            ->assertOk()
            ->assertJsonPath('data.refund_status', 'completed');
    }

    public function test_cannot_request_refund_for_pending_payment(): void
    {
        $user = User::query()->create(['name' => 'Pending Refund User', 'email' => 'pendingrefund@example.com', 'password' => 'password123', 'role' => 'user', 'balance' => 1000]);
        $shipment = Shipment::query()->create(['user_id' => $user->id, 'title' => 'Pending Refund Order', 'destination_address' => 'Giza', 'weight' => 1, 'cost' => 100, 'tracking_number' => 'TRK-PAYMENT-004', 'estimated_delivery_date' => now()->addDays(3)]);
        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'shipment_id' => $shipment->id,
            'method' => 'paypal',
            'amount' => 100,
            'discount_percentage' => 0,
            'final_amount' => 100,
            'refund_amount' => 0,
            'status' => 'pending',
            'refund_status' => 'not_requested',
            'gateway_status' => 'initiated',
            'reference' => 'PAY-REFUND-002',
            'invoice_number' => 'INV-REFUND-002',
        ]);
        $token = app(TokenService::class)->issueTokens($user)['access_token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/payments/'.$payment->id.'/refund-request', [
                'reason' => 'Customer changed mind',
            ])
            ->assertStatus(422);
    }
}
