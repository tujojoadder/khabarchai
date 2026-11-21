<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration
{
    public function up(): void
    {
        DB::table('restaurant_payouts')->whereIn('status', ['pending', 'carried'])
            ->where('total_amount', 0)->whereNull('carried_to_payout_id')->whereNull('reference')
            ->update(['status' => 'settled', 'updated_at' => now()]);
    }
    public function down(): void
    {
        DB::table('restaurant_payouts')->where('status', 'settled')->where('total_amount', 0)
            ->update(['status' => 'carried', 'updated_at' => now()]);
    }
};
