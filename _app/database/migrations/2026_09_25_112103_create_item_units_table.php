<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_units', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // বাংলা লেবেল: পিস, বক্স, কেজি, প্লেট
            $table->string('slug')->unique(); // piece, box, kg, plate
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_units');
    }
};
