<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained('restaurants');

            // Soptah: Shukrobar 00:00 -> Brihoshpotibar 23:59
            $table->date('week_start');
            $table->date('week_end');

            // Soptah shesh-e freeze kora hishab (pore commission % bodlale-o purano hishab bodlabe na)
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('sales', 12, 2)->default(0);            // mot bikri
            $table->decimal('advance_total', 12, 2)->default(0);    // online-e advance (platform-er kache)
            $table->decimal('cash_total', 12, 2)->default(0);       // dokane nogod pawa
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);           // restaurant-ke dite hobe

            $table->string('status', 20)->default('pending');       // pending | paid
            $table->string('payout_method')->nullable();            // snapshot, jemon "bKash •••8821"
            $table->string('reference')->nullable();                // bKash trx id / bank ref
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['restaurant_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_payouts');
    }
};
