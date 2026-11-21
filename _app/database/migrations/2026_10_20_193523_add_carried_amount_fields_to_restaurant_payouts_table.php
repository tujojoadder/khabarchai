<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // status ekhon: pending | paid | carried  (enum thakle string kore nei)
        DB::statement("ALTER TABLE restaurant_payouts MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");

        Schema::table('restaurant_payouts', function (Blueprint $t) {
            // amount       = shudhu ei soptaher net (advance - commission)
            // carried_in   = ager soptah(gulo) theke jhule asha taka (minimum-er niche chhilo)
            // total_amount = amount + carried_in  -> admin ei taka-i pathabe
            $t->decimal('carried_in', 12, 2)->default(0)->after('amount');
            $t->decimal('total_amount', 12, 2)->default(0)->after('carried_in');
            $t->decimal('minimum_amount', 12, 2)->default(0)->after('total_amount'); // freeze-er shomoyer minimum

            // carried record-ta kon payout-e mile gechhe (null = ekhono jhule ache)
            $t->unsignedBigInteger('carried_to_payout_id')->nullable()->after('status');

            $t->unsignedBigInteger('paid_by')->nullable()->after('paid_at'); // je admin pay korlo
            $t->string('note', 255)->nullable()->after('paid_by');

            $t->index('status');
            $t->index('carried_to_payout_id');
        });

        // purano record-e total = amount
        DB::statement('UPDATE restaurant_payouts SET total_amount = amount');
    }

    public function down(): void
    {
        Schema::table('restaurant_payouts', function (Blueprint $t) {
            $t->dropIndex(['status']);
            $t->dropIndex(['carried_to_payout_id']);
            $t->dropColumn(['carried_in', 'total_amount', 'minimum_amount', 'carried_to_payout_id', 'paid_by', 'note']);
        });
    }
};
