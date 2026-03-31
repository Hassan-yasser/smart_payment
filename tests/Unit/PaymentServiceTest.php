<?php

namespace Tests\Unit;

use App\Factories\PaymentFactory;
use App\Models\Shipment;
use App\Models\User;
use App\Services\PaymentService;
use App\Strategies\WalletPayment;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    
    public function test_payment_factory_returns_wallet_strategy(): void
    {
        $this->assertInstanceOf(WalletPayment::class, app(PaymentFactory::class)->make('wallet'));
    }

    
    public function test_payment_invoice_payload_contains_core_fields(): void
    {
        $user = User::query()->create(['name' => 'Invoice User', 'email' => 'invoice@example.com', 'password' => 'password123', 'role' => 'user']);
        $shipment = Shipment::query()->create([
            'user_id' => $user->id,
            'title' => 'Invoice Shipment',
            'destination_address' => 'Cairo',
            'weight' => 1,
            'cost' => 75,
            'status' => 'processing',
            'tracking_number' => 'TRK-INVOICE-001',
            'estimated_delivery_date' => now()->addDays(3),
        ]);
        $payment = $user->payments()->create([
            'shipment_id' => $shipment->id,
            'method' => 'wallet',
            'amount' => 100,
            'discount_percentage' => 0,
            'final_amount' => 100,
            'refund_amount' => 0,
            'status' => 'completed',
            'refund_status' => 'not_requested',
            'gateway_status' => 'wallet_approved',
            'reference' => 'PAY-INVOICE-001',
            'invoice_number' => 'INV-INVOICE-001',
            'paid_at' => now(),
        ]);

        $invoice = app(PaymentService::class)->invoice($user, $payment->id);

        $this->assertSame('INV-INVOICE-001', $invoice['invoice_number']);
        $this->assertSame('PAY-INVOICE-001', $invoice['payment_reference']);
    }
}
