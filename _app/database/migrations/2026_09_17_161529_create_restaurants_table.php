<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {

            $table->id();

            // Basic Information
            $table->string('name');
            $table->string('user_name')->unique();
            $table->string('owner_name')->nullable();
            $table->string('email')->unique();
            $table->string('phone')->unique();
            $table->string('password');

            // Images
            $table->string('logo_url')->nullable();
            $table->string('cover_url')->nullable();

            // Location
            $table->string('address', 500)->nullable();
            $table->string('division_id')->nullable();
            $table->string('district_id')->nullable();
            $table->string('upazila_id')->nullable();
            $table->decimal('latitude', 11, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Restaurant Status
            $table->string('status')->default('pending');
            // pending, approved, rejected

            $table->boolean('is_blocked')->default(false);

            // Payout Information
            $table->unsignedBigInteger('payout_method_id')->nullable();

            // bkash, nagad, bank

            $table->string('payout_account_number')->nullable();
            $table->string('payout_account_holder_name')->nullable();

            // Bank Information
            $table->string('payout_bank_name')->nullable();
            $table->string('payout_branch_name')->nullable();
            $table->string('payout_routing_number')->nullable();

            // Email Verification
            $table->timestamp('email_verified_at')->nullable();

            // Remember Me
            $table->rememberToken();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
