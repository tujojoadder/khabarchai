<?php

namespace Database\Seeders;

use App\Models\FoodCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FoodCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'রান্না করা খাবার',
            'প্যাকেটজাত পণ্য',
            'নাস্তা ও ফাস্ট ফুড',
            'অন্যান্য খাদ্যপণ্য',
        ];

        foreach ($categories as $name) {
            FoodCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }
    }
}
