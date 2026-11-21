<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\FoodListing;
use App\Models\Rating;
use App\Models\Restaurant;

class ShopController extends Controller
{
    public function show(string $slug)
    {
        $user = auth('web')->user();
        $loc = $user->locations()->where('is_default', true)->first();

        // Restaurant + user-er default location theke distance
        $restaurant = Restaurant::query()
            ->select('restaurants.*')
            ->selectRaw(
                '(6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))) AS distance_km',
                [$loc->latitude, $loc->longitude, $loc->latitude]
            )
            ->with('type:id,name')
            ->where('user_name', $slug)
            ->where('status', 'approved')
            ->where('is_blocked', false)
            ->first();

        // Block / suspend / delete / bhul slug: 404 er bodole shundor page
        if (! $restaurant) {
            return response()->view('user.shop.unavailable', [], 404);
        }
        // Ei shop-er ekhon-o cholchhe emon offer (home page-er moto same filter)
        $foods = FoodListing::query()
            ->with('itemUnit:id,name')
            ->where('restaurant_id', $restaurant->id)
            ->where('is_draft', false)
            ->where('remaining_quantity', '>', 0)
            ->where(function ($q) {
                $q->whereDate('pickup_date', '>', today())
                    ->orWhere(function ($q) {
                        $q->where('pickup_date', today()->toDateString())
                            ->where('pickup_end_time', '>=', now()->format('H:i:s'));
                    });
            })
            ->orderBy('pickup_date')
            ->orderBy('pickup_start_time')
            ->paginate(24, ['*'], 'foods_page')->appends(request()->except('page'));

        // food-card partial-er jonno restaurant + distance set kora (extra query lagbe na)
        $foods->getCollection()->each(function ($f) use ($restaurant) {
            $f->setRelation('restaurant', $restaurant);
            $f->distance_km = $restaurant->distance_km;
        });

        $stats = ['offers' => (int) $restaurant->listings_count, 'collected' => (int) $restaurant->collected_count];

        // Follow state + real follower count
        $isFollowing = $user->followedRestaurants()
            ->where('restaurants.id', $restaurant->id)
            ->exists();

        $followersCount = (int) $restaurant->followers_count;

        // ---- Rating / Review ----
        $canRate = $user->hasOrderedFrom($restaurant->id);
        $myRating = $canRate
            ? Rating::where('user_id', $user->id)->where('restaurant_id', $restaurant->id)->first()
            : null;

        // 1-5 star breakdown  [5 => 12, 4 => 3, ...]
        $dist = collect(range(1, 5))->mapWithKeys(fn ($star) => [$star => (int) $restaurant->{'rating_'.$star.'_count'}]);

        $reviews = Rating::with('user:id,name')
            ->where('restaurant_id', $restaurant->id)
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->fragment('reviews');

        return view('user.shop.index', compact(
            'restaurant',
            'foods',
            'stats',
            'isFollowing',
            'followersCount',
            'canRate',
            'myRating',
            'dist',
            'reviews'
        ));
    }
}
