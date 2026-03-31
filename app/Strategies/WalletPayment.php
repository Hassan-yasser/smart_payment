<?php

namespace App\Strategies;

use App\Models\Payment;
use App\Models\User;

class WalletPayment implements PaymentMethodInterface
{
    
    public function pay(User $user, Payment $payment, array $payload = []): array
    {
        $success = $user->balance >= $payment->final_amount;

        return [
            'success' => $success,
            'gateway_status' => $success ? 'wallet_approved' : 'insufficient_balance',
            'reference' => 'WALLET-'.strtoupper((string) str()->random(10)),
        ];
    }
}
