<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\FoodListing;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user('web')->cartItems()
            ->whereHas('foodListing') // soft-deleted listing cart-e dekhabe na
            ->with([
                'foodListing.restaurant:id,name,user_name,status,is_blocked',
                'foodListing.itemUnit:id,name',
            ])
            ->latest()
            ->get();

        // Stock kome gele cart-er quantity auto-kome jabe.
        // (Idempotent, ar checkout page stock-er sathe milte hole DB-te save-i lagbe.)
        foreach ($items as $item) {
            $food = $item->foodListing;

            if ($food->remaining_quantity > 0 && $item->quantity > min(99, $food->remaining_quantity)) {
                $item->update(['quantity' => min(99, $food->remaining_quantity)]);
            }
        }

        return view('user.cart.index', [
            'items' => $items,
            'advancePercent' => SiteSetting::advancePercent(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'food_listing_id' => ['required', 'integer', 'exists:food_listings,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $user = $request->user('web');
        $food = FoodListing::with('restaurant:id,status,is_blocked')->findOrFail($data['food_listing_id']);
        $shop = $food->restaurant;

        if (! $shop || $shop->status !== 'approved' || $shop->is_blocked || ! $food->isAvailable()) {
            return $this->fail($request, 'এই আইটেমটি এখন আর পাওয়া যাচ্ছে না।');
        }

        $clamped = false;

        DB::transaction(function () use ($user, $food, $data, &$clamped) {
            $user->cartItems()->firstOrCreate(['food_listing_id' => $food->id], ['quantity' => 0]);
            $cart = Cart::where('user_id', $user->id)
                ->where('food_listing_id', $food->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentFood = FoodListing::with('restaurant')->lockForUpdate()->findOrFail($food->id);
            $this->ensureAvailable($currentFood);
            $remaining = (int) $currentFood->remaining_quantity;
            $wanted = $cart->quantity + $data['quantity'];

            // Stock-er beshi add kora jabe na (kom-pokkhe 1)
            $cart->quantity = min($wanted, $remaining, 99);
            $cart->save();

            $clamped = $wanted > $cart->quantity;
        }, 3);

        $message = $clamped
            ? 'স্টক ও সর্বোচ্চ ৯৯টির সীমা অনুযায়ী কার্ট আপডেট হয়েছে।'
            : 'কার্টে যোগ করা হয়েছে।';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'clamped' => $clamped,
                'count' => $this->cartCount($request),
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * "অর্ডার করুন" (Buy now): cart-e ei item-er quantity set kore sorasori checkout page-e pathay.
     * Add-to-cart-er moto joma hoy na, bortoman cart quantity-ke chosen quantity diye replace kore.
     */
    public function buyNow(Request $request)
    {
        $data = $request->validate([
            'food_listing_id' => ['required', 'integer', 'exists:food_listings,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $user = $request->user('web');
        $food = FoodListing::with('restaurant:id,status,is_blocked')->findOrFail($data['food_listing_id']);
        $shop = $food->restaurant;

        if (! $shop || $shop->status !== 'approved' || $shop->is_blocked || ! $food->isAvailable()) {
            return back()->withErrors(['cart' => 'এই আইটেমটি এখন আর পাওয়া যাচ্ছে না।']);
        }

        $cart = DB::transaction(function () use ($user, $food, $data) {
            $user->cartItems()->firstOrCreate(['food_listing_id' => $food->id], ['quantity' => 0]);
            $cart = Cart::where('user_id', $user->id)
                ->where('food_listing_id', $food->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentFood = FoodListing::with('restaurant')->lockForUpdate()->findOrFail($food->id);
            $this->ensureAvailable($currentFood);
            $remaining = (int) $currentFood->remaining_quantity;
            $cart->quantity = min($data['quantity'], $remaining, 99);
            $cart->save();

            return $cart;
        }, 3);

        return redirect()->route('user.checkout', $cart);
    }

    public function update(Request $request, Cart $cart)
    {
        $this->ensureOwner($request, $cart);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);

        $cart = DB::transaction(function () use ($cart, $data, $request) {
            $current = Cart::where('user_id', $request->user('web')->id)->lockForUpdate()->findOrFail($cart->id);
            $food = FoodListing::with('restaurant')->lockForUpdate()->findOrFail($current->food_listing_id);
            $this->ensureAvailable($food);
            $current->update(['quantity' => min($data['quantity'], (int) $food->remaining_quantity, 99)]);

            return $current;
        }, 3);

        if ($request->expectsJson()) {
            return response()->json($this->itemPayload($request, $cart));
        }

        return back();
    }

    public function destroy(Request $request, Cart $cart)
    {
        $this->ensureOwner($request, $cart);
        $cart->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'কার্ট থেকে সরানো হয়েছে।',
                'count' => $this->cartCount($request),
            ]);
        }

        return back();
    }

    /** Cart page-er ekta row refresh korar data (AJAX update-er response) */
    private function itemPayload(Request $request, Cart $cart): array
    {
        $cart->load('foodListing.restaurant:id,name,user_name,status,is_blocked');

        $food = $cart->foodListing;
        $p = $cart->pricing();

        return [
            'quantity' => $cart->quantity,
            'max' => max(1, min(99, (int) $food->remaining_quantity)),
            'purchasable' => $cart->isPurchasable(),
            'line_text' => 'মোট ' . $this->money($p['subtotal'])
                . ' · অগ্রিম ' . $p['advance_percent'] . '% = ' . $this->money($p['advance'])
                . ($p['below_minimum'] ? ' · ন্যূনতম অর্ডার ' . $this->money($p['minimum_online']) . ', পরিমাণ বাড়ান' : ''),
            'count' => $this->cartCount($request),
        ];
    }

    // Cart page-er item count-er sathe mil rakhte: soft-deleted listing gonay na
    private function cartCount(Request $request): int
    {
        return $request->user('web')->cartItems()->whereHas('foodListing')->count();
    }

    private function money(float|int|string $n): string
    {
        return '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    }

    private function ensureOwner(Request $request, Cart $cart): void
    {
        abort_unless((int) $cart->user_id == (int) $request->user('web')->id, 403);
    }

    private function fail(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->withErrors(['cart' => $message]);
    }

    private function ensureAvailable(FoodListing $food): void
    {
        $shop = $food->restaurant;
        if (
            ! $shop || $shop->status !== 'approved' || $shop->is_blocked ||
            ! $food->isAvailable()
        ) {
            throw ValidationException::withMessages(['cart' => 'এই আইটেমটি এখন আর পাওয়া যাচ্ছে না।']);
        }
    }
}
