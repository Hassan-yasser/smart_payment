<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Seeder;

class SmartPaySeeder extends Seeder
{
    
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@smartpay.test'],
            [
                'name' => 'Admin SmartPay',
                'password' => 'password123',
                'role' => 'admin',
                'balance' => 5000,
                'is_active' => true,
            ]
        );

        $user = User::query()->updateOrCreate(
            ['email' => 'user@smartpay.test'],
            [
                'name' => 'SmartPay User',
                'password' => 'password123',
                'role' => 'user',
                'balance' => 1200,
                'is_active' => true,
            ]
        );

        $shipment = Shipment::query()->firstOrCreate(
            ['tracking_number' => 'TRK-SEED-0001'],
            [
                'user_id' => $user->id,
                'title' => 'Sample Shipment',
                'destination_address' => 'Cairo, Egypt',
                'weight' => 2,
                'cost' => 150,
                'status' => 'pending',
                'estimated_delivery_date' => now()->addDays(3),
            ]
        );

        Payment::query()->firstOrCreate(
            ['reference' => 'SEED-PAY-0001'],
            [
                'user_id' => $user->id,
                'shipment_id' => $shipment->id,
                'method' => 'wallet',
                'amount' => 150,
                'discount_percentage' => 5,
                'final_amount' => 142.50,
                'refund_amount' => 0,
                'status' => 'completed',
                'refund_status' => 'not_requested',
                'gateway_status' => 'wallet_approved',
                'description' => 'Seed payment',
                'paid_at' => now(),
                'invoice_number' => 'INV-SEED-0001',
            ]
        );
    }
}
