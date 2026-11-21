<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this column; fresh archive installs do not.
        if (! Schema::hasColumn('restaurants', 'restaurant_type_id')) {
            Schema::table('restaurants', function (Blueprint $table) {
                $table->foreignId('restaurant_type_id')->nullable()->constrained('restaurant_types')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Preserve restaurant classification, including columns that predated this migration.
    }
};
