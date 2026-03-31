<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;

class WalletLedgerService
{
    
    public function record(
        User $user,
        string $type,
        string $direction,
        float $amount,
        ?Payment $payment = null,
        ?string $description = null,
        array $meta = []
    ): WalletTransaction {
        $balanceBefore = (float) $user->balance;
        $balanceAfter = $direction === 'credit'
            ? $balanceBefore + $amount
            : $balanceBefore - $amount;

        return WalletTransaction::query()->create([
            'user_id' => $user->id,
            'payment_id' => $payment?->id,
            'type' => $type,
            'direction' => $direction,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'reference' => $payment?->reference,
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}
