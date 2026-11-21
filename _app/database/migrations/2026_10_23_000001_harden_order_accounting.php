<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Legacy payouts have no order ledger. Refuse ambiguous history rather than pay twice.
        DB::table('restaurant_payouts')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $r) {
                $q = DB::table('orders')->where('restaurant_id', $r->restaurant_id)
                    ->where('payment_status', 'paid')->whereIn('status', ['collected', 'no_show'])
                    ->whereBetween('pickup_date', [$r->week_start, $r->week_end]);
                if ((int) $q->count() !== (int) $r->orders_count ||
                    abs((float) (clone $q)->sum('advance_amount') - (float) $r->advance_total) > 0.005) {
                    throw new RuntimeException('Legacy payout #'.$r->id.' does not match settled orders. Reconcile its orders before migration; no automatic reassignment is safe.');
                }
            }
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('payment_checked_at')->nullable()->index();
            $t->decimal('commission_percent', 5, 2)->default(10);
            $t->decimal('commission_amount', 12, 2)->default(0);
            $t->unsignedBigInteger('restaurant_payout_id')->nullable()->index();
            $t->boolean('is_refund_payed')->default(false);
        });
        DB::table('orders')->update(['commission_amount' => DB::raw('ROUND(subtotal * 0.10, 2)'), 'is_refund_payed' => DB::raw('CASE WHEN refunded_at IS NULL THEN 0 ELSE 1 END')]);
        DB::table('restaurant_payouts')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $r) {
                $orders = DB::table('orders')->where('restaurant_id', $r->restaurant_id)
                    ->where('payment_status', 'paid')->whereIn('status', ['collected', 'no_show'])
                    ->whereBetween('pickup_date', [$r->week_start, $r->week_end])
                    ->whereNull('restaurant_payout_id')->orderBy('id')->get();
                $allocated = 0;
                foreach ($orders as $index => $order) {
                    $base = $order->status === 'collected' ? $order->subtotal : $order->advance_amount;
                    $amount = round((float) $base * (float) $r->commission_percent / 100, 2);
                    if ($index === $orders->count() - 1) {
                        $amount = round((float) $r->commission_amount - $allocated, 2);
                    }
                    $allocated += $amount;
                    DB::table('orders')->where('id', $order->id)->update([
                        'restaurant_payout_id' => $r->id,
                        'commission_percent' => $r->commission_percent,
                        'commission_amount' => $amount,
                    ]);
                }
            }
        });
        DB::table('site_settings')->insertOrIgnore(['key' => 'commission_percent', 'value' => '10']);
        DB::table('site_settings')->updateOrInsert(['key' => 'gateway_charge_percent'], ['value' => '0']);
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['payment_checked_at', 'commission_percent', 'commission_amount', 'restaurant_payout_id', 'is_refund_payed']));
    }
};
