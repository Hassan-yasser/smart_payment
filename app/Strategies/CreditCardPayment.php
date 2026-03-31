<?php

namespace App\Strategies;

use App\Models\Payment;
use App\Models\User;

class CreditCardPayment implements PaymentMethodInterface
{
    
    public function pay(User $user, Payment $payment, array $payload = []): array
    {
        $success = strlen((string) ($payload['card_number'] ?? '')) >= 12;

        return [
            'success' => $success,
            'gateway_status' => $success ? 'approved' : 'invalid_card',
            'reference' => 'CARD-'.strtoupper((string) str()->random(10)),
        ];
    }
}
