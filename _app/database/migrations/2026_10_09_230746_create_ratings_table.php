<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->unsignedTinyInteger('rating');          // 1-5
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'restaurant_id']);   // ekjon user = ekta review
            $table->index(['restaurant_id', 'created_at']);
        });

        // Average ar count restaurants table-e rakhbo (following page e already use hocche)
        Schema::table('restaurants', function (Blueprint $table) {
            if (! Schema::hasColumn('restaurants', 'rating')) {
                $table->decimal('rating', 2, 1)->default(0);
            }
            if (! Schema::hasColumn('restaurants', 'rating_count')) {
                $table->unsignedInteger('rating_count')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
