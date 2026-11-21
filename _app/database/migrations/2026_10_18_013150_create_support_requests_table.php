<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_requests', function (Blueprint $table) {
            $table->id();

            // কে পাঠাল: restaurant | customer (পরে কাস্টমারের জন্যও একই টেবিল চলবে)
            $table->string('user_type', 20);
            $table->unsignedBigInteger('user_id');

            $table->string('category', 30);                 // payout | pickup | listing | account | other
            $table->string('order_ref', 50)->nullable();    // যা টাইপ করেছে (কোড/নম্বর)
            $table->unsignedBigInteger('order_id')->nullable(); // মিলে গেলে আসল অর্ডার
            $table->text('message');
            $table->string('image')->nullable();
            $table->boolean('is_urgent')->default(false);

            $table->string('status', 20)->default('open'); // open | in_progress | resolved
            $table->text('admin_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['user_type', 'user_id']);
            $table->index(['status', 'is_urgent']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_requests');
    }
};
