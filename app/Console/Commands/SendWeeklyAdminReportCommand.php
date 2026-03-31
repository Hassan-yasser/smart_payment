<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SendWeeklyAdminReportCommand extends Command
{
    protected $signature = 'smartpay:weekly-admin-report';
    protected $description = 'Send weekly admin reports';

    
    public function handle(): int
    {
        return self::SUCCESS;
    }
}
