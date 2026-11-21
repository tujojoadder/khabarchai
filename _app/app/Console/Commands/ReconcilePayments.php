<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\PaymentReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile {--days=30} {--limit=100}';

    protected $description = 'Recover missed validated payments without browser callbacks';

    public function handle(PaymentReconciliationService $service): int
    {
        $errors = 0;
        $orders = Order::where(function ($query) {
                $query->whereIn('payment_status', ['pending', 'failed', 'cancelled', 'expired'])
                    ->orWhere(function ($query) {
                        $query->whereIn('payment_status', ['paid', 'refund_due'])->whereHas('transaction', fn ($tx) => $tx->whereNull('store_amount'));
                    });
            })
            ->whereNotNull('transaction_id')->where('created_at', '>=', now()->subDays(max(1, (int) $this->option('days'))))
            ->where('created_at', '<=', now()->subMinutes(5))
            ->orderBy('payment_checked_at')->orderBy('id')->limit(max(1, min(1000, (int) $this->option('limit'))))->get();
        foreach ($orders as $order) {
            try {
                $service->reconcile($order);
            } catch (Throwable $e) {
                $errors++;
                // Never log exception text: gateway URLs contain merchant credentials.
                Log::warning('Payment reconciliation failed', ['order_id' => $order->id]);
            }
            Order::whereKey($order->id)->update(['payment_checked_at' => now()]);
        }
        $this->info('Checked '.$orders->count().' payments; errors: '.$errors);

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
