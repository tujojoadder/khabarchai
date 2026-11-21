<?php

use App\Support\StoredStatistics;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('MySQL/MariaDB required for transactional summary triggers.');
        }
        if (app()->environment('production') && ! app()->isDownForMaintenance()) {
            throw new RuntimeException('Enable maintenance mode and pause cron/queues before the summary backfill.');
        }
        if (($bad = StoredStatistics::ledgerError()) !== null) {
            throw new RuntimeException('Payout ledger mismatch #'.$bad.'. Reconcile transfer/order history before migrating.');
        }
        foreach (StoredStatistics::columns() as $table => $columns) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, fn (Blueprint $t) => $t->unsignedBigInteger('id')->primary());
            }
            $missing = array_filter($columns, fn ($type, $name) => ! Schema::hasColumn($table, $name), ARRAY_FILTER_USE_BOTH);
            if ($missing) {
                Schema::table($table, function (Blueprint $t) use ($missing) {
                    foreach ($missing as $name => $type) {
                        if ($type === 'integer') {
                            $t->bigInteger($name)->default(0);
                        } else {
                            $t->decimal($name, $type === 'precision' ? 24 : 20, $type === 'precision' ? 6 : 2)->default(0);
                        }
                    }
                });
            }
        }
        DB::table('platform_statistics')->insertOrIgnore(['id' => 1]);
        foreach (['original_unit_price', 'savings_amount'] as $col) {
            if (! Schema::hasColumn('orders', $col)) {
                Schema::table('orders', fn (Blueprint $t) => $col === 'original_unit_price' ? $t->decimal($col, 12, 2)->nullable() : $t->decimal($col, 12, 2)->default(0));
            }
        }
        if (! Schema::hasColumn('orders', 'savings_snapshot_known')) {
            Schema::table('orders', fn (Blueprint $t) => $t->boolean('savings_snapshot_known')->default(false));
        }
        DB::statement('UPDATE orders SET original_unit_price=unit_price,savings_amount=0 WHERE original_unit_price IS NULL');
        if (! Schema::hasTable('daily_order_statistics')) {
            Schema::create('daily_order_statistics', function (Blueprint $t) {
                $t->unsignedBigInteger('restaurant_id');
                $t->date('day');
                $t->primary(['restaurant_id', 'day']);
                foreach (StoredStatistics::orders('R') as $col => $expr) {
                    if (str_contains($col, 'count') || $col === 'total_orders') {
                        $t->bigInteger($col)->default(0);
                    } else {
                        $t->decimal($col, $col === 'weighted_rate_total' ? 24 : 20, $col === 'weighted_rate_total' ? 6 : 2)->default(0);
                    }
                }
            });
        }
        if (! Schema::hasColumn('restaurants', 'accepting_orders')) {
            Schema::table('restaurants', function (Blueprint $t) {
                $t->boolean('accepting_orders')->default(true);
                $t->json('weekly_schedule')->nullable();
                $t->json('notification_preferences')->nullable();
                $t->time('default_pickup_start')->nullable();
                $t->time('default_pickup_end')->nullable();
            });
        }
        if (! Schema::hasTable('restaurant_notifications')) {
            Schema::create('restaurant_notifications', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('restaurant_id');
                $t->string('event_key')->unique();
                $t->string('type', 30)->default('system');
                $t->string('title');
                $t->text('message');
                $t->timestamp('read_at')->nullable();
                $t->timestamps();
                $t->index(['restaurant_id', 'id']);
                $t->index(['restaurant_id', 'read_at']);
            });
        }
        if (! Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->string('event_key')->unique();
                $t->string('title');
                $t->text('message');
                $t->timestamp('read_at')->nullable();
                $t->timestamps();
                $t->index(['user_id', 'id']);
                $t->index(['user_id', 'read_at']);
            });
        }
        foreach (['admin_password_reset_tokens', 'restaurant_password_reset_tokens'] as $table) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function (Blueprint $t) {
                    $t->string('email')->primary();
                    $t->string('token');
                    $t->timestamp('created_at')->nullable();
                });
            }
        }
        foreach (['divisions', 'districts', 'upazilas'] as $geo) {
            if (! Schema::hasTable($geo)) {
                Schema::create($geo, function (Blueprint $t) use ($geo) {
                    $t->id();
                    if ($geo === 'districts') {
                        $t->unsignedBigInteger('division_id')->index();
                    }if ($geo === 'upazilas') {
                        $t->unsignedBigInteger('district_id')->index();
                    }
                    $t->string('name_en');
                    $t->string('bn_name');
                    $t->boolean('status')->default(true);
                    $t->string('url')->nullable();
                    if ($geo === 'districts') {
                        $t->decimal('lat', 10, 7)->nullable();
                        $t->decimal('lon', 10, 7)->nullable();
                    }$t->timestamps();
                });
            }
        }
        $indexes = [
            'orders' => [['user_id', 'payment_status', 'status', 'id'], ['restaurant_id', 'pickup_date', 'payment_status', 'status', 'id'], ['restaurant_payout_id', 'payment_status', 'status', 'pickup_date'], ['payment_status', 'created_at', 'id'], ['payment_status', 'payment_checked_at', 'id'], ['user_id', 'id'], ['restaurant_id', 'id'], ['restaurant_id', 'pickup_code', 'payment_status', 'status'], ['user_id', 'restaurant_id', 'payment_status']],
            'food_listings' => [['restaurant_id', 'is_draft', 'status', 'pickup_date'], ['is_draft', 'status', 'pickup_date'], ['restaurant_id', 'created_at'], ['name'], ['restaurant_id', 'id']],
            'restaurant_payouts' => [['status', 'paid_at']], 'restaurants' => [['name'], ['orders_count'], ['status', 'is_blocked', 'id'], ['status', 'is_blocked', 'latitude', 'longitude']], 'ratings' => [['restaurant_id', 'created_at', 'id']], 'users' => [['created_at'], ['name'], ['orders_count'], ['total_spent'], ['is_blocked', 'created_at']], 'support_requests' => [['user_type', 'user_id', 'status', 'id']],
        ];
        foreach ($indexes as $table => $groups) {
            foreach ($groups as $i => $cols) {
                $name = 'kc_'.$table.'_scale_'.$i;
                $exists = DB::table('information_schema.statistics')->where('table_schema', DB::connection()->getDatabaseName())->where('table_name', $table)->where('index_name', $name)->exists();
                if (! $exists) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($cols, $name));
                }
            }
        }
        StoredStatistics::dropTriggers();
        StoredStatistics::rebuild();
        StoredStatistics::installTriggers();
    }

    public function down(): void
    {
        // Preserve financial/snapshot columns. Only stop projections; restore from backup for a full rollback.
        StoredStatistics::dropTriggers();
    }
};
