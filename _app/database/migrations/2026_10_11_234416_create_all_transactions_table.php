<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per successfully validated SSLCommerz payment.
        Schema::create('all_transactions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('restaurant_id')->nullable();

            // Our own transaction id (same as orders.transaction_id) and SSLCommerz ids
            $table->string('tran_id', 50)->unique();
            $table->string('val_id', 100)->nullable()->index();
            $table->string('bank_tran_id', 100)->nullable();

            $table->string('status', 30);                       // VALID | VALIDATED
            $table->decimal('amount', 10, 2);                   // amount the customer paid
            $table->decimal('store_amount', 10, 2)->nullable(); // amount after SSLCommerz's cut
            $table->string('currency', 3)->default('BDT');

            // How they paid (e.g. BKASH-BKash, VISA-Dutch Bangla, NAGAD-Nagad)
            $table->string('card_type', 100)->nullable();
            $table->string('card_no', 50)->nullable();          // masked by SSLCommerz
            $table->string('card_brand', 50)->nullable();
            $table->string('card_issuer', 150)->nullable();
            $table->string('card_issuer_country', 100)->nullable();

            $table->unsignedTinyInteger('risk_level')->nullable();
            $table->string('risk_title', 100)->nullable();

            $table->timestamp('tran_date')->nullable();         // time reported by SSLCommerz
            $table->string('source', 10);                       // success | ipn (which callback recorded it first)
            $table->json('gateway_response')->nullable();       // full validation API response

            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('all_transactions');
    }
};
