<?php

namespace App\Console\Commands;

use App\Models\FoodListing;
use Illuminate\Console\Command;

class ExpireFoodListings extends Command
{
    protected $signature = 'listings:expire';

    protected $description = 'Stock ar pickup somoy onujayi listing-er status thik rakhe (sold_out / active / expired)';

    public function handle(): int
    {
        $today = today();
        $nowTime = now()->format('H:i:s');

        // ১. স্টক শেষ -> sold_out (শুধু active লিস্টিং)
        $soldOut = FoodListing::query()
            ->where('status', 'active')
            ->where('is_draft', false)
            ->where('remaining_quantity', '<=', 0)
            ->update(['status' => 'sold_out']);

        // ২. সময় শেষ -> expired (active ও sold_out দুটোই)
        $expired = FoodListing::query()
            ->whereIn('status', ['active', 'sold_out'])
            ->where('is_draft', false)
            ->where(function ($q) use ($today, $nowTime) {
                $q->where('pickup_date', '<', $today)
                    ->orWhere(function ($q) use ($today, $nowTime) {
                        $q->where('pickup_date', $today)
                            ->where('pickup_end_time', '<', $nowTime);
                    });
            })
            ->update(['status' => 'expired']);

        // ৩. স্টক ফিরে এসেছে ও সময় আছে -> আবার active
        $restored = FoodListing::query()
            ->where('status', 'sold_out')
            ->where('is_draft', false)
            ->where('remaining_quantity', '>', 0)
            ->where(function ($q) use ($today, $nowTime) {
                $q->where('pickup_date', '>', $today)
                    ->orWhere(function ($q) use ($today, $nowTime) {
                        $q->where('pickup_date', $today)
                            ->where('pickup_end_time', '>=', $nowTime);
                    });
            })
            ->update(['status' => 'active']);

        $this->info("sold_out: {$soldOut}, expired: {$expired}, restored: {$restored}");

        return self::SUCCESS;
    }
}
