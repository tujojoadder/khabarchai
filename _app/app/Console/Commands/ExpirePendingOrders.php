<?php

namespace App\Console\Commands;

use App\Services\OrderPaymentService;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending {--minutes= : Override the default pending timeout (minutes)}';

    protected $description = 'Release stock and cart items of orders whose SSLCommerz payment is still pending after the timeout';

    public function handle(OrderPaymentService $payments): int
    {
        $minutes = $this->option('minutes') !== null
            ? max(1, (int) $this->option('minutes'))
            : OrderPaymentService::PENDING_MINUTES;

        $released = $payments->expirePending($minutes);

        $this->info("Expired {$released} pending order(s) older than {$minutes} minutes.");

        return self::SUCCESS;
    }
}
