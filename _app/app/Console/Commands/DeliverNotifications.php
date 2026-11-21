<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DeliverNotifications extends Command
{
    protected $signature = 'notifications:deliver {--limit=20}';
    protected $description = 'Notification delivery is disabled';

    public function handle(): int
    {
        $this->info('Notifications are disabled.');
        return self::SUCCESS;
    }
}
