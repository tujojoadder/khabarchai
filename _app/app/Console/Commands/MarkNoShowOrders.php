<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

/**
 * Paid kintu pickup-er somoy shesh hoye gelew nite ashe ni (status ekhono 'confirmed') -> status = 'no_show'.
 * payment_status 'paid'-i thake (taka ferot hobe kina seta business decision, ekhane refund kora hoy na).
 */
class MarkNoShowOrders extends Command
{
    /** Pickup window shesh hoyar por koto minute porjonto restaurant 'collected' mark korte pare */
    private const GRACE_MINUTES = Order::PICKUP_GRACE_MINUTES;

    protected $signature = 'orders:mark-no-show {--grace= : Override grace minutes after pickup end}';

    protected $description = 'Mark paid orders as no_show when the pickup window (plus grace) is over and nobody collected them';

    public function handle(): int
    {
        $grace = $this->option('grace') !== null ? max(0, (int) $this->option('grace')) : self::GRACE_MINUTES;
        $cutoff = now()->subMinutes($grace);

        // Shudhu 'confirmed' row update hoy, tai restaurant ekhoni 'collected' mark korle seta ovr-write hobe na
        $count = Order::query()
            ->where('payment_status', 'paid')
            ->where('status', 'confirmed')
            ->where(function ($q) use ($cutoff) {
                $q->where('pickup_date', '<', $cutoff->toDateString())
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->where('pickup_date', $cutoff->toDateString())
                            ->where('pickup_end_time', '<=', $cutoff->format('H:i:s'));
                    });
            })
            ->update(['status' => 'no_show']);

        $this->info("Marked {$count} order(s) as no_show (grace {$grace} min).");

        return self::SUCCESS;
    }
}
