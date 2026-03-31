<?php

namespace App\Console\Commands;

use App\Jobs\SendStatusNotificationJob;
use App\Models\Payment;
use Illuminate\Console\Command;

class RemindPendingPaymentsCommand extends Command
{
    protected $signature = 'smartpay:remind-pending-payments';
    protected $description = 'Send reminders for pending payments';

    
    public function handle(): int
    {
        Payment::query()->where('status', 'pending')->with('user')->chunkById(50, function ($payments) {
            foreach ($payments as $payment) {
                SendStatusNotificationJob::dispatch($payment->user, 'pending_payment_reminder', 'pending', ['payment_id' => $payment->id]);
            }
        });
        return self::SUCCESS;
    }
}
