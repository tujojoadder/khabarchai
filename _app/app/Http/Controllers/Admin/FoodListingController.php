<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\AdminFoodListingsDataTable;
use App\Http\Controllers\Controller;
use App\Models\FoodCategory;
use App\Models\FoodListing;
use App\Models\Order;
use App\Services\AccountLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class FoodListingController extends Controller
{
    /** Pickup shesh hoyar koto ghontar moddhe thakle "মেয়াদ শেষ হচ্ছে" gona hobe */
    private const EXPIRING_HOURS = 2;

    public function index(AdminFoodListingsDataTable $dataTable)
    {
        // Normal request -> admin.food-listings.index, AJAX -> DataTable JSON
        return $dataTable->render('admin.food-listings.index', [
            'stats' => $this->stats(),
            'categories' => FoodCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** "বিস্তারিত দেখুন" modal-er data */
    public function show(FoodListing $listing): JsonResponse
    {
        $listing->load([
            'restaurant' => fn ($q) => $q->withTrashed(),
            'itemUnit:id,name',
            'foodCategory:id,name',
        ]);

        $o = (object) ['total' => $listing->orders_count, 'qty' => $listing->ordered_quantity, 'advance' => $listing->advance_total, 'collected' => $listing->collected_count, 'no_show' => $listing->no_show_count, 'upcoming' => $listing->ongoing_count];

        [$badge, $label] = AdminFoodListingsDataTable::statusMeta($listing);
        $shop = $listing->restaurant;

        return response()->json([
            'id' => $listing->id,
            'name' => $listing->name,
            'description' => $listing->description ?: '—',
            'image' => $listing->image_src,
            'category' => $listing->foodCategory?->name ?? '—',
            'unit' => $listing->item_quantity
                ? trim($listing->item_quantity.' '.($listing->itemUnit?->name ?? ''))
                : '—',
            'restaurant' => $shop?->name ?? 'মুছে ফেলা রেস্টুরেন্ট',
            'restaurant_username' => $shop?->user_name,
            'restaurant_phone' => $shop?->phone ?: '—',
            'price' => $this->money($listing->discounted_price),
            'price_old' => $this->money($listing->original_price),
            'discount' => AdminFoodListingsDataTable::discountPercent($listing),
            'quantity' => (int) $listing->quantity,
            'remaining' => (int) $listing->remaining_quantity,
            'pickup' => $listing->pickupWindowLabel(),
            'pickup_address' => $listing->pickup_address ?: ($shop?->address ?: '—'),
            'status' => ['badge' => $badge, 'label' => $label],
            'created' => $listing->created_at?->format('d M Y, g:i A'),
            'orders' => [
                'total' => (int) $o->total,
                'qty' => (int) $o->qty,
                'advance' => $this->money($o->advance),
                'collected' => (int) $o->collected,
                'no_show' => (int) $o->no_show,
                'upcoming' => (int) $o->upcoming,
            ],
        ]);
    }

    /**
     * Soft delete. Jar pickup/payment ekhono cholchhe emon order thakle mochha jabe na
     * (customer advance diye felechhe, khabar ar paowa jabe na).
     */
    public function destroy(FoodListing $listing): JsonResponse
    {
        app(AccountLifecycle::class)->remove('listing', $listing->id);

        return response()->json(['message' => 'রেকর্ড সরানো হয়েছে।', 'stats' => $this->stats()]);
    }

    private function stats(): array
    {
        $s = DB::table('platform_statistics')->where('id', 1)->first();
        $expiring = FoodListing::where('is_draft', false)->where('status', 'active')->whereBetween('pickup_date', [today()->toDateString(), now()->addHours(self::EXPIRING_HOURS)->toDateString()])->whereRaw('TIMESTAMP(pickup_date,pickup_end_time) BETWEEN ? AND ?', [now(), now()->addHours(self::EXPIRING_HOURS)])->count();

        return ['active' => (int) $s->active_listings_count, 'sold_out' => (int) $s->sold_out_listings_count, 'avg_discount' => round($s->discount_rate_count > 0 ? $s->discount_rate_total / $s->discount_rate_count : 0).'%', 'expiring' => $expiring];
    }

    private function money(float|int|string|null $n): string
    {
        return '৳'.number_format((float) $n, 2);
    }
}
