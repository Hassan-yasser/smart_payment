<?php

namespace App\Strategies;

use App\Models\Payment;
use App\Models\User;

class PaypalPayment implements PaymentMethodInterface
{
    
    public function pay(User $user, Payment $payment, array $payload = []): array
    {
        $success = $payment->final_amount <= 10000;

        return [
            'success' => $success,
            'gateway_status' => $success ? 'approved' : 'gateway_limit_exceeded',
            'reference' => 'PAYPAL-'.strtoupper((string) str()->random(10)),
        ];
    }
}
