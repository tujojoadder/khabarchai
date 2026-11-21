<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_listings', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('restaurant_id')->nullable();

            // Basic info
            $table->string('image_url')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('food_category_id')->nullable();

            // Quantity & pricing
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('item_quantity')->nullable();
            $table->unsignedBigInteger('item_unit_id')->nullable();
            $table->decimal('original_price', 10, 2);
            $table->decimal('discounted_price', 10, 2);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedInteger('remaining_quantity')->default(0);
            $table->unsignedInteger('confirmed_order')->default(0);

            // Pickup window
            $table->date('pickup_date');
            $table->time('pickup_start_time');
            $table->time('pickup_end_time');
            $table->string('pickup_address', 500)->nullable();

            // State
            $table->boolean('is_draft')->default(false);
            $table->string('status')->default('active'); // active, sold_out, expired

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_listings');
    }
};
