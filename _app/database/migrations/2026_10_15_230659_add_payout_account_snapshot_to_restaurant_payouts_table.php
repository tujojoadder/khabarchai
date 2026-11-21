<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_payouts', function (Blueprint $table) {
            // ফ্রিজের সময়ের অ্যাকাউন্ট snapshot (পরে রেস্টুরেন্ট বদলালেও এটা বদলাবে না)
            $table->unsignedBigInteger('payout_method_id')->nullable()->after('status');
            $table->string('payout_account_number')->nullable()->after('payout_method_id');
            $table->string('payout_account_holder_name')->nullable()->after('payout_account_number');
            $table->string('payout_bank_name')->nullable()->after('payout_account_holder_name');
            $table->string('payout_branch_name')->nullable()->after('payout_bank_name');
            $table->string('payout_routing_number')->nullable()->after('payout_branch_name');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_payouts', function (Blueprint $table) {
            $table->dropColumn([
                'payout_method_id',
                'payout_account_number',
                'payout_account_holder_name',
                'payout_bank_name',
                'payout_branch_name',
                'payout_routing_number',
            ]);
        });
    }
};
