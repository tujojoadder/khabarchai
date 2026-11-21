<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $upgrade = ! Schema::hasColumn('admins', 'is_super_admin');
        Schema::table('admins', function (Blueprint $table) use ($upgrade) {
            if ($upgrade) {
                $table->boolean('is_super_admin')->default(false);
            }
            if (! Schema::hasColumn('admins', 'permissions')) {
                $table->json('permissions')->nullable();
            }
            if (! Schema::hasColumn('admins', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
        // Existing administrators keep their previous full access; new accounts default to restricted staff.
        if ($upgrade) {
            DB::table('admins')->update(['is_super_admin' => true, 'is_active' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('admins', fn (Blueprint $table) => $table->dropColumn(['is_super_admin', 'permissions', 'is_active']));
    }
};
