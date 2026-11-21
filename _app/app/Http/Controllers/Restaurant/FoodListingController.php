<?php

namespace App\Http\Controllers\Restaurant;

use App\DataTables\RestaurantFoodListingsDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFoodListingRequest;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\ItemUnit;
use App\Models\Order;
use App\Services\SafeImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodListingController extends Controller
{
    public function index(RestaurantFoodListingsDataTable $dataTable)
    {
        $restaurant = Auth::guard('restaurant')->user();

        $today = FoodListing::where('restaurant_id', $restaurant->id)
            ->where('is_draft', false)->where('pickup_date', today()->toDateString())
            ->selectRaw("COUNT(*) AS all_count,
                COALESCE(SUM(status = 'active'), 0) AS active_count,
                COALESCE(SUM(status = 'sold_out'), 0) AS sold_out_count,
                COALESCE(SUM(status = 'expired'), 0) AS expired_count,
                COALESCE(SUM(CASE WHEN status = 'active' THEN remaining_quantity ELSE 0 END), 0) AS boxes_left")
            ->first();
        $counts = ['all' => (int) $today->all_count, 'active' => (int) $today->active_count, 'sold_out' => (int) $today->sold_out_count, 'expired' => (int) $today->expired_count];
        $listingsCount = $counts['all'];
        $boxesLeftTotal = (int) $today->boxes_left;

        return $dataTable->render('restaurant.food-listings.index', compact(
            'restaurant',
            'counts',
            'listingsCount',
            'boxesLeftTotal'
        ));
    }

    public function create()
    {
        $restaurant = Auth::guard('restaurant')->user();
        $units = ItemUnit::orderBy('id')->get(); // quantity ও item_quantity — দুটো dropdown-এই ব্যবহার হবে
        $categories = FoodCategory::orderBy('id')->get();

        return view('restaurant.food-listings.create', compact('restaurant', 'units', 'categories'));
    }

    public function store(StoreFoodListingRequest $request)
    {
        $restaurant = Auth::guard('restaurant')->user();
        $validated = $request->validated();

        $validated['restaurant_id'] = $restaurant->id;

        if (empty($validated['pickup_address'])) {
            $validated['pickup_address'] = $restaurant->address;
        }

        $orig = (float) $validated['original_price'];
        $disc = (float) $validated['discounted_price'];
        $validated['discount_percent'] = $orig > 0
            ? (int) round((($orig - $disc) / $orig) * 100)
            : 0;

        $validated['remaining_quantity'] = $validated['quantity'];
        $validated['confirmed_order'] = 0;

        if ($request->hasFile('image')) {
            $validated['image_url'] = app(SafeImageStorage::class)->store($request->file('image'), 'food-listings');
        }

        // পরে
        $validated['status'] = 'active';
        $validated['is_draft'] = false;

        try {
            FoodListing::create($validated);
        } catch (\Throwable $e) {
            foreach (['image_url', 'logo_url', 'cover_url'] as $field) {
                if (isset($validated[$field])) {
                    app(SafeImageStorage::class)->delete($validated[$field]);
                }
            }
            throw $e;
        }

        return redirect()
            ->route('restaurant.food-listing.index')
            ->with('success', 'লিস্টিং সফলভাবে প্রকাশিত হয়েছে।');
    }

    public function destroy(Request $request, FoodListing $listing)
    {
        abort_unless((int) $listing->restaurant_id === (int) $request->user('restaurant')->id, 403);
        DB::transaction(function () use ($listing) {
            $f = FoodListing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
            if (Order::where('food_listing_id', $f->id)->whereIn('payment_status', ['pending', 'paid'])->where('status', 'confirmed')->exists()) {
                throw ValidationException::withMessages(['listing' => 'পিকআপ বা পেমেন্ট বাকি থাকলে লিস্টিং সরানো যাবে না।']);
            }
            $f->delete();
        }, 3);

        return redirect()->route('restaurant.food-listing.index')->with('success','লিস্টিং সরানো হয়েছে।');
    }
}
