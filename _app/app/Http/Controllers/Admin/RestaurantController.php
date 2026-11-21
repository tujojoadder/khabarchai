<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\AdminRestaurantsDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRestaurantRequest;
use App\Models\District;
use App\Models\Division;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantPayoutMethod;
use App\Models\Upazila;
use App\Services\AccountLifecycle;
use App\Services\SafeImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RestaurantController extends Controller
{
    public function index(AdminRestaurantsDataTable $dataTable)
    {
        return $dataTable->render('admin.restaurants.index', ['stats' => $this->stats(), 'filters' => \App\Support\RestaurantFilters::validated(request())]);
    }

    public function create()
    {
        $payoutMethods = RestaurantPayoutMethod::where('is_active', true)
            ->get(['id', 'name', 'is_bank']);

        $divisions = Division::orderBy('name_en')->get(['id', 'name_en', 'bn_name']);

        // lat/lon সহ পুরো লিস্ট — map-এ pin ফেলার পর কাছাকাছি District বের করতে ব্যবহার হবে
        $districts = District::orderBy('name_en')
            ->get(['id', 'division_id', 'name_en', 'bn_name', 'lat', 'lon']);

        return view('admin.restaurants.create', compact('payoutMethods', 'divisions', 'districts'));
    }

    public function store(StoreRestaurantRequest $request)
    {
        $validated = $request->validated();
        if (! $request->user('admin')->canAccess('restaurants.approve')) {
            $validated['status'] = 'pending';
        }

        $validated['user_name'] = generate_unique_username(Restaurant::class, $validated['name']);

        if ($request->hasFile('logo_url')) {
            $validated['logo_url'] = app(SafeImageStorage::class)->store($request->file('logo_url'), 'restaurants/logos');
        }

        if ($request->hasFile('cover_url')) {
            $validated['cover_url'] = app(SafeImageStorage::class)->store($request->file('cover_url'), 'restaurants/covers');
        }

        $validated['password'] = Hash::make($validated['password']);

        try {
            Restaurant::create($validated);
        } catch (\Throwable $e) {
            foreach (['image_url', 'logo_url', 'cover_url'] as $field) {
                if (isset($validated[$field])) {
                    app(SafeImageStorage::class)->delete($validated[$field]);
                }
            }
            throw $e;
        }

        return redirect()
            ->route('admin.restaurants')
            ->with('success', 'Restaurant created successfully.');
    }

    /** "বিস্তারিত দেখুন" modal-er data (JSON) */
    public function show(Restaurant $restaurant): JsonResponse
    {
        $counted = ['confirmed', 'collected', 'no_show'];

        // paid order-er hishab (PayoutService-er moto: collected -> subtotal, baki -> shudhu advance)
        $o = (object) ['total' => $restaurant->orders_count, 'collected' => $restaurant->collected_count, 'no_show' => $restaurant->no_show_count, 'upcoming' => $restaurant->ongoing_count, 'sales' => $restaurant->total_spent];

        $recent = Order::where('restaurant_id', $restaurant->id)
            ->whereIn('payment_status', ['paid', 'refund_due'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $x) => [
                'code' => $x->pickup_code,
                'food' => $x->food_name,
                'quantity' => (int) $x->quantity,
                'subtotal' => $this->money($x->subtotal),
                'status' => $this->orderStatusLabel($x),
                'date' => $x->created_at?->format('d M Y'),
            ]);

        $listings = FoodListing::where('restaurant_id', $restaurant->id)->where('is_draft', false);

        $area = collect([
            Upazila::find($restaurant->upazila_id)?->bn_name,
            District::find($restaurant->district_id)?->bn_name,
            Division::find($restaurant->division_id)?->bn_name,
        ])->filter()->implode(', ');

        [$statusLabel, $statusClass] = $this->statusBadge($restaurant);

        return response()->json([
            'id' => $restaurant->id,
            'name' => $restaurant->name,
            'user_name' => $restaurant->user_name,
            'owner_name' => $restaurant->owner_name ?: '—',
            'email' => $restaurant->email ?: '—',
            'phone' => $restaurant->phone ?: '—',
            'type' => $restaurant->type?->name ?? '—',
            'address' => $restaurant->address ?: '—',
            'area' => $area ?: '—',
            'hours' => $restaurant->opening_hours ?: '—',
            'description' => $restaurant->description ?: '—',
            'logo' => FoodListing::resolveResturantImageUrl($restaurant->logo_url),
            'joined' => $restaurant->created_at?->format('d M Y'),
            'status' => $restaurant->status,
            'blocked' => (bool) $restaurant->is_blocked,
            'status_label' => $statusLabel,
            'status_class' => $statusClass,
            'rating' => (int) $restaurant->rating_count > 0 ? number_format((float) $restaurant->rating, 1) : '—',
            'rating_count' => (int) $restaurant->rating_count,
            'followers' => (int) $restaurant->followers_count,
            'listings' => (int) $restaurant->listings_count,
            'active_listings' => (int) $restaurant->active_listings_count,
            'orders' => (int) $o->total,
            'collected' => (int) $o->collected,
            'no_show' => (int) $o->no_show,
            'upcoming' => (int) $o->upcoming,
            'sales' => auth('admin')->user()->canAccess('restaurants.finance') ? $this->money($o->sales) : 'অনুমতি নেই',
            'payout' => auth('admin')->user()->canAccess('restaurants.finance') ? $this->payoutLabel($restaurant) : 'অনুমতি নেই',
            'recent' => auth('admin')->user()->canAccess('restaurants.finance') ? $recent : [],
            'can_view_finance' => auth('admin')->user()->canAccess('restaurants.finance'),
        ]);
    }

    /** pending / rejected -> approved */
    public function approve(Restaurant $restaurant): JsonResponse
    {
        if (! in_array($restaurant->status, ['pending', 'rejected'], true)) {
            return response()->json(['message' => 'এই রেস্টুরেন্টটি আগেই অনুমোদিত।'], 422);
        }

        $restaurant->forceFill(['status' => 'approved'])->save();

        return response()->json([
            'message' => 'রেস্টুরেন্টটি অনুমোদন করা হয়েছে।',
            'stats' => $this->stats(),
        ]);
    }

    /** pending -> rejected */
    public function reject(Restaurant $restaurant): JsonResponse
    {
        if ($restaurant->status !== 'pending') {
            return response()->json(['message' => 'শুধু পেন্ডিং রেস্টুরেন্ট বাতিল করা যায়।'], 422);
        }

        $restaurant->forceFill(['status' => 'rejected'])->save();

        return response()->json([
            'message' => 'রেস্টুরেন্টের আবেদন বাতিল করা হয়েছে।',
            'stats' => $this->stats(),
        ]);
    }

    /** Block <-> Unblock */
    public function toggleBlock(Restaurant $restaurant): JsonResponse
    {
        $restaurant->forceFill(['is_blocked' => ! $restaurant->is_blocked])->save();

        return response()->json([
            'blocked' => (bool) $restaurant->is_blocked,
            'message' => $restaurant->is_blocked
                ? 'রেস্টুরেন্টকে ব্লক করা হয়েছে।'
                : 'রেস্টুরেন্টকে আনব্লক করা হয়েছে।',
            'stats' => $this->stats(),
        ]);
    }

    /** Soft delete. Pickup baki thaka paid order thakle mochha jabe na. */
    public function destroy(Restaurant $restaurant): JsonResponse
    {
        app(AccountLifecycle::class)->remove('restaurant', $restaurant->id);

        return response()->json(['message' => 'রেকর্ড সরানো হয়েছে।', 'stats' => $this->stats()]);
    }

    private function stats(): array
    {
        $s = DB::table('platform_statistics')->where('id', 1)->first();

        return ['active' => (int) $s->shops_active, 'pending' => (int) $s->shops_pending, 'blocked' => (int) $s->shops_blocked];
    }

    private function statusBadge(Restaurant $r): array
    {
        if ($r->is_blocked) {
            return ['ব্লকড', 'status-danger'];
        }

        return match ($r->status) {
            'approved' => ['সক্রিয়', 'status-success'],
            'rejected' => ['বাতিল', 'status-danger'],
            default => ['পেন্ডিং', 'status-warning'],
        };
    }

    private function payoutLabel(Restaurant $r): string
    {
        if (! $r->payout_method_id || ! $r->payout_account_number) {
            return '—';
        }

        $method = RestaurantPayoutMethod::withTrashed()->find($r->payout_method_id)?->name ?? 'অ্যাকাউন্ট';
        $last4 = substr((string) $r->payout_account_number, -4);

        return $method.' •••'.$last4;
    }

    private function orderStatusLabel(Order $o): string
    {
        if ($o->payment_status === 'refund_due') {
            return 'রিফান্ড বাকি';
        }

        return match ($o->status) {
            'collected' => 'সংগৃহীত',
            'no_show' => 'নেয়নি',
            'cancelled' => 'বাতিল',
            default => 'পিকআপ বাকি',
        };
    }

    private function money(float|int|string|null $n): string
    {
        return '৳'.number_format((float) $n, 2);
    }
}
