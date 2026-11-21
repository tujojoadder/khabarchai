<?php

namespace Database\Seeders;

use App\Models\ItemUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ItemUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            'পিস',
            'বক্স',
            'প্লেট',
            'কেজি',
            'প্যাক',
        ];

        foreach ($units as $name) {
            ItemUnit::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }
    }
}
