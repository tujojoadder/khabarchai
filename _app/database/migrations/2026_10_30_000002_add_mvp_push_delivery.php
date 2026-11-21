<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['user_notifications', 'restaurant_notifications'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->string('action_path', 500)->nullable();
                $t->timestamp('push_processed_at')->nullable()->index();
            });
            DB::table($name)->update(['push_processed_at' => now()]);
        }
        Schema::table('food_listings', fn (Blueprint $t) => $t->timestamp('notification_announced_at')->nullable()->index());
        DB::table('food_listings')->update(['notification_announced_at' => now()]);
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->string('role', 20);
            $t->unsignedBigInteger('actor_id');
            $t->char('auth_version',64);
            $t->char('endpoint_hash', 64)->unique();
            $t->text('endpoint');
            $t->text('public_key');
            $t->text('auth_token');
            $t->timestamps();
            $t->index(['role', 'actor_id']);
        });
        Schema::create('notification_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('event_key', 100)->unique();
            $t->string('audience', 20);
            $t->unsignedBigInteger('restaurant_id')->nullable();
            $t->unsignedBigInteger('listing_id')->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->string('title', 120);
            $t->text('message');
            $t->string('action_path', 500)->nullable();
            $t->unsignedBigInteger('max_recipient_id')->default(0);
            $t->unsignedBigInteger('last_recipient_id')->default(0);
            $t->unsignedInteger('inbox_count')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
            $t->index(['finished_at', 'id']);
        });
        Schema::create('push_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained('push_subscriptions')->cascadeOnDelete();
            $t->string('source_role', 20);
            $t->unsignedBigInteger('source_id');
            $t->json('payload');
            $t->unsignedTinyInteger('priority')->default(10);
            $t->string('status', 20)->default('pending');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('available_at');
            $t->timestamp('expires_at');
            $t->timestamp('lease_until')->nullable();
            $t->string('lease_token', 36)->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->string('last_error', 80)->nullable();
            $t->timestamps();
            $t->unique(['subscription_id', 'source_role', 'source_id'], 'push_delivery_once');
            $t->index(['status', 'available_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_deliveries');
        Schema::dropIfExists('notification_campaigns');
        Schema::dropIfExists('push_subscriptions');
        Schema::table('food_listings', fn (Blueprint $t) => $t->dropColumn('notification_announced_at'));
        foreach (['user_notifications', 'restaurant_notifications'] as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropColumn(['action_path', 'push_processed_at']));
        }
    }
};
