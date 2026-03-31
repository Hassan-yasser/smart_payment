<?php

namespace App\Factories;

use App\Strategies\CreditCardPayment;
use App\Strategies\PaymentMethodInterface;
use App\Strategies\PaypalPayment;
use App\Strategies\WalletPayment;
use InvalidArgumentException;

class PaymentFactory
{
    
    public function make(string $method): PaymentMethodInterface
    {
        return match ($method) {
            'paypal' => new PaypalPayment(),
            'credit_card' => new CreditCardPayment(),
            'wallet' => new WalletPayment(),
            default => throw new InvalidArgumentException('Unsupported payment method'),
        };
    }
}
