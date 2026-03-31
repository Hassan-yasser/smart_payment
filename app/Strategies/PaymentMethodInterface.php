<?php

namespace App\Strategies;

use App\Models\Payment;
use App\Models\User;

interface PaymentMethodInterface
{
    
    public function pay(User $user, Payment $payment, array $payload = []): array;
}
