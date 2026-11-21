<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\FoodListing;
use App\Models\Upazila;
use Carbon\Carbon;

class FoodController extends Controller
{
    private const MORE_FOODS_RADIUS_KM = 10; // km: ei doorotter moddhe-r khabar

    private const MORE_FOODS_LIMIT = 8; // random koyta dekhabe

    public function show(int $id)
    {
        $loc = auth('web')->user()->locations()->where('is_default', true)->first();

        // User-er default location theke restaurants-er distance (haversine, km)
        $distanceSql = '(6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(restaurants.latitude)) * cos(radians(restaurants.longitude) - radians(?)) + sin(radians(?)) * sin(radians(restaurants.latitude)))))';
        $bindings = [$loc->latitude, $loc->longitude, $loc->latitude];

        $food = FoodListing::query()
            ->select('food_listings.*')
            ->selectRaw($distanceSql.' AS distance_km', $bindings)
            ->join('restaurants', 'restaurants.id', '=', 'food_listings.restaurant_id')
            ->whereNull('restaurants.deleted_at')
            ->where('restaurants.status', 'approved')
            ->where('restaurants.is_blocked', false)
            ->where('food_listings.is_draft', false)
            ->where('food_listings.id', $id)
            ->with(['restaurant', 'itemUnit:id,name', 'foodCategory:id,name'])
            ->firstOrFail();

        // Shop-er area (upazila) naam
        $area = Upazila::find($food->restaurant->upazila_id)?->bn_name;

        // Ekhono nite pare kina: stock ache + pickup window shesh hoy nai
        $pickupEnd = Carbon::parse($food->pickup_date->format('Y-m-d').' '.$food->pickup_end_time);
        $isAvailable = $food->remaining_quantity > 0 && $pickupEnd->isFuture();

        // ---- Aro khabar: 10 km-er moddhe, random 12ta, pagination nai ----
        // (home/shop-er moto same "ekhono nite pare" filter, ar ei food-ta bad)
        $moreFoods = FoodListing::query()
            ->select('food_listings.*')
            ->selectRaw($distanceSql.' AS distance_km', $bindings)
            ->join('restaurants', 'restaurants.id', '=', 'food_listings.restaurant_id')
            ->whereNull('restaurants.deleted_at')
            ->where('restaurants.status', 'approved')
            ->where('restaurants.is_blocked', false)
            ->where('food_listings.is_draft', false)
            ->where('food_listings.remaining_quantity', '>', 0)
            ->where('food_listings.id', '!=', $food->id)
            ->where(function ($q) {
                $q->whereDate('food_listings.pickup_date', '>', today())
                    ->orWhere(function ($q) {
                        $q->whereDate('food_listings.pickup_date', today())
                            ->where('food_listings.pickup_end_time', '>=', now()->format('H:i:s'));
                    });
            })
            ->having('distance_km', '<=', self::MORE_FOODS_RADIUS_KM)
            ->with(['restaurant', 'itemUnit:id,name'])
            ->orderByDesc('food_listings.id')
            ->limit(self::MORE_FOODS_LIMIT)
            ->get();

        return view('user.food.index', compact('food', 'area', 'isAvailable', 'moreFoods'));
    }
}
