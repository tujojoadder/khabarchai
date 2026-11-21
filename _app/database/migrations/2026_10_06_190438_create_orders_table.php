<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Item-wise payment: ekta order = ekta food item
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('pickup_code', 12);

            $table->foreignId('user_id')->constrained();
            $table->foreignId('restaurant_id')->constrained();
            $table->foreignId('food_listing_id')->nullable()->constrained()->nullOnDelete();

            // Order-er somoy-er snapshot (listing pore bodlale order-er data na bodlay)
            $table->string('food_name');
            $table->string('food_image')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);

            $table->unsignedTinyInteger('advance_percent');
            $table->decimal('advance_amount', 10, 2);
            $table->decimal('due_amount', 10, 2);

            // SSLCommerz ashle: payment_status unpaid -> pending -> paid / failed
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('payment_method', 50)->nullable();
            $table->string('transaction_id')->nullable()->index();
            $table->timestamp('paid_at')->nullable();

            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_reference', 100)->nullable();
            $table->unsignedBigInteger('refunded_by')->nullable(); // admin id

            // confirmed | collected | cancelled
            $table->string('status', 20)->default('confirmed')->index();

            $table->date('pickup_date');
            $table->time('pickup_start_time');
            $table->time('pickup_end_time');
            $table->timestamp('collected_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
