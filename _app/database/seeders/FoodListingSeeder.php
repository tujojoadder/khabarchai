<?php

namespace Database\Seeders;

use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\ItemUnit;
use App\Models\Restaurant;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FoodListingSeeder extends Seeder
{
    /**
     * Demo listings for the restaurant food-listings index page.
     * Mixes active / sold_out / expired so all three tabs and card
     * states (badge, discount pill, action button) have data to render.
     *
     * Run:  php artisan db:seed --class=FoodListingSeeder
     * (also seeds categories/units first if they don't exist yet)
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Demo listings cannot be seeded in production.');
        }
        $this->call([
            FoodCategorySeeder::class,
            ItemUnitSeeder::class,
        ]);

        $restaurant = Restaurant::first();

        if (! $restaurant) {
            $this->command->warn('No restaurant found — seed a restaurant first, then re-run FoodListingSeeder.');

            return;
        }

        $categories = FoodCategory::pluck('id', 'name');
        $units = ItemUnit::pluck('id', 'name');

        $piece = $units['পিস'] ?? $units->first();
        $box = $units['বক্স'] ?? $units->first();
        $plate = $units['প্লেট'] ?? $units->first();
        $pack = $units['প্যাক'] ?? $units->first();

        $biryani = $categories['বিরিয়ানি ও পোলাও'] ?? $categories->first();
        $snacks = $categories['স্ন্যাকস'] ?? $categories->first();
        $combo = $categories['ভাত-তরকারি কম্বো'] ?? $categories->first();
        $bakery = $categories['বেকারি ও ডেজার্ট'] ?? $categories->first();
        $fastfood = $categories['ফাস্ট ফুড'] ?? $categories->first();
        $drinks = $categories['পানীয়'] ?? $categories->first();

        $today = Carbon::today();

        // [name, description, category_id, item_quantity, unit_id,
        //  quantity, orig_price, disc_price, status, days_offset,
        //  start_time, end_time]
        $rows = [
            ['চিকেন বিরিয়ানি বক্স', 'সুগন্ধি চালে রান্না চিকেন বিরিয়ানি, দিনের শেষে বাড়তি অংশ।', $biryani, 1, $box, 10, 220, 130, 'active', 0, '19:00', '21:00'],
            ['ভেজিটেবল সমুচা', 'গরম গরম মচমচে সবজি সমুচা।', $snacks, 6, $piece, 15, 90, 45, 'active', 0, '17:00', '20:00'],
            ['মাটন কষা কম্বো', 'মাটন কষা, ভাত ও সালাদসহ ফুল প্লেট।', $combo, 1, $plate, 6, 320, 190, 'active', 0, '20:00', '22:00'],
            ['ফ্রুট কাস্টার্ড কাপ', 'তাজা ফল ও কাস্টার্ডের মিশ্রণ, ছোট কাপে।', $bakery, 1, $piece, 12, 80, 40, 'active', 1, '18:00', '20:30'],
            ['চিকেন ফ্রাই বাকেট', 'ক্রিস্পি চিকেন ফ্রাই, ৪ পিসের বাকেট।', $fastfood, 4, $pack, 8, 260, 150, 'active', 1, '19:30', '22:00'],
            ['বিফ তেহারি বক্স', 'মসলাদার বিফ তেহারি, সীমিত পরিমাণে।', $biryani, 1, $box, 5, 200, 110, 'sold_out', 0, '19:00', '21:00'],
            ['ডোনাট প্যাক (৬ পিস)', 'মিক্সড ফ্লেভার ডোনাট, দিনের শেষের বাড়তি স্টক।', $bakery, 6, $pack, 4, 300, 150, 'sold_out', 0, '18:00', '20:00'],
            ['ডাল-ভাত-ভর্তা কম্বো', 'ঘরোয়া স্বাদের ডাল-ভাত-ভর্তা প্যাকেজ।', $combo, 1, $plate, 10, 120, 60, 'expired', -1, '13:00', '15:00'],
            ['লাচ্ছি (মিষ্টি)', 'ঠান্ডা মিষ্টি লাচ্ছি, বোতলজাত।', $drinks, 1, $piece, 20, 60, 30, 'expired', -2, '16:00', '18:00'],
            ['পাস্তা বক্স', 'হোয়াইট সস পাস্তা, এক দিনের বাড়তি প্রোডাকশন।', $fastfood, 1, $box, 7, 180, 95, 'expired', -1, '20:00', '22:00'],
        ];

        foreach ($rows as [$name, $desc, $categoryId, $itemQty, $unitId, $qty, $orig, $disc, $status, $dayOffset, $start, $end]) {
            $remaining = match ($status) {
                'sold_out' => 0,
                'expired' => random_int(0, (int) floor($qty * 0.3)), // some unsold leftovers when it lapsed
                default => random_int((int) ceil($qty * 0.3), $qty),
            };

            $discountPercent = $orig > 0 ? (int) round((($orig - $disc) / $orig) * 100) : 0;

            FoodListing::create([
                'restaurant_id' => $restaurant->id,
                'image_url' => null, // falls back to placeholder image in the DataTable
                'name' => $name,
                'description' => $desc,
                'food_category_id' => $categoryId,
                'quantity' => $qty,
                'remaining_quantity' => $remaining,
                'confirmed_order' => $qty - $remaining,
                'item_quantity' => $itemQty,
                'item_unit_id' => $unitId,
                'original_price' => $orig,
                'discounted_price' => $disc,
                'discount_percent' => $discountPercent,
                'pickup_date' => $today->copy()->addDays($dayOffset),
                'pickup_start_time' => $start,
                'pickup_end_time' => $end,
                'pickup_address' => $restaurant->address ?? null,
                'is_draft' => false,
                'status' => $status,
            ]);
        }

        $this->command->info('Seeded '.count($rows).' food listings for restaurant #'.$restaurant->id.'.');
    }
}
