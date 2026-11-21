<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['accepting_orders', 'weekly_schedule', 'default_pickup_start', 'default_pickup_end'] as $column) {
            if (Schema::hasColumn('restaurants', $column)) {
                Schema::table('restaurants', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    public function down(): void
    {
        // Rolling back restores columns with defaults, not removed schedule data.
        if (! Schema::hasColumn('restaurants', 'accepting_orders')) {
            Schema::table('restaurants', function (Blueprint $table) {
                $table->boolean('accepting_orders')->default(true);
                $table->json('weekly_schedule')->nullable();
                $table->time('default_pickup_start')->nullable();
                $table->time('default_pickup_end')->nullable();
            });
        }
    }
};
