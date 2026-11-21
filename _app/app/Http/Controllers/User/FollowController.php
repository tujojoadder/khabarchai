<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowController extends Controller
{
    /**
     * User je dokan gulo follow kore sheigulo (notun follow age) + default location theke distance
     */
    public function index(Request $request)
    {
        $user = $request->user('web');
        $loc = $user->locations()->where('is_default', true)->first();

        $restaurants = $user->followedRestaurants()
            ->select('restaurants.*')
            ->selectRaw(
                '(6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(restaurants.latitude)) * cos(radians(restaurants.longitude) - radians(?)) + sin(radians(?)) * sin(radians(restaurants.latitude))))) AS distance_km',
                [$loc->latitude, $loc->longitude, $loc->latitude]
            )
            ->withTrashed()
            ->with('type:id,name')
            ->orderByDesc('restaurant_followers.created_at')
            ->paginate(12);

        if ($restaurants->isEmpty() && $restaurants->currentPage() > 1) {
            return redirect()->route('user.following');
        }

        return view('user.following.index', compact('restaurants'));
    }

    /**
     * Follow <-> Following toggle. Shop slug = restaurants.user_name
     */
    public function toggle(Request $request, string $slug)
    {
        $shop = Restaurant::withTrashed()->where('user_name', $slug)->firstOrFail();
        $following = DB::transaction(function () use ($request, $shop) {
            $id = $request->user('web')->id;
            User::whereKey($id)->lockForUpdate()->firstOrFail();
            $existing = DB::table('restaurant_followers')->where('user_id', $id)->where('restaurant_id', $shop->id);
            if ($existing->exists()) {
                $existing->delete();

                return false;
            }
            abort_unless(! $shop->trashed() && $shop->status === 'approved' && ! $shop->is_blocked, 403);
            DB::table('restaurant_followers')->insert(['user_id' => $id, 'restaurant_id' => $shop->id, 'created_at' => now(), 'updated_at' => now()]);

            return true;
        }, 3);

        if ($request->expectsJson()) {
            return response()->json([
                'following' => $following,
                'followers' => (int) $shop->fresh()->followers_count,
            ]);
        }

        return back();
    }
}
