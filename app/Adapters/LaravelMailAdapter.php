<?php

namespace App\Adapters;

use Illuminate\Support\Facades\Mail;

class LaravelMailAdapter implements MailAdapterInterface
{
    
    public function send(string $to, string $mailableClass, array $payload = []): void
    {
        Mail::to($to)->queue(new $mailableClass(...array_values($payload)));
    }
}
