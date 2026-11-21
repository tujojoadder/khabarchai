<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['orders' => 'refund_reference', 'restaurant_payouts' => 'reference'] as $table => $column) {
            if (DB::table($table)->select($column)->whereNotNull($column)->groupBy($column)->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Duplicate financial references exist in ' . $table . '; reconcile before migrating.');
            }
        }
        Schema::table('orders', fn(Blueprint $t) => $t->unique('refund_reference', 'orders_refund_reference_unique'));
        Schema::table('restaurant_payouts', fn(Blueprint $t) => $t->unique('reference', 'payouts_reference_unique'));
    }

    public function down(): void
    {
        Schema::table('orders', fn(Blueprint $t) => $t->dropUnique('orders_refund_reference_unique'));
        Schema::table('restaurant_payouts', fn(Blueprint $t) => $t->dropUnique('payouts_reference_unique'));
    }
};
