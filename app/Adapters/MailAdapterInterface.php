<?php

namespace App\Adapters;

interface MailAdapterInterface
{
    
    public function send(string $to, string $mailableClass, array $payload = []): void;
}
