<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\OrderPaymentService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(private OrderPaymentService $payments) {}

    /**
     * Ekta cart item-er checkout page (item-wise payment).
     */
    public function index(Request $request, Cart $cart)
    {
        abort_unless($cart->user_id == $request->user('web')->id, 403);

        $cart->load(['foodListing.restaurant', 'foodListing.itemUnit']);

        if (! $cart->foodListing || ! $cart->isPurchasable()) {
            return redirect()->route('user.cart')
                ->withErrors(['cart' => 'এই আইটেমটি এখন আর পাওয়া যাচ্ছে না।']);
        }

        return view('user.checkout.index', [
            'cart' => $cart,
            'food' => $cart->foodListing,
            'shop' => $cart->foodListing->restaurant,
            'pricing' => $cart->pricing(),
        ]);
    }

    /**
     * Step 1 of the SSLCommerz payment.
     *
     * Inside one DB transaction: create the order as payment_status = 'pending', RESERVE the stock
     * (remaining_quantity is reduced now, so nobody else can take the last item while this customer
     * is on the gateway page) and take the item out of the cart. Then redirect to the SSLCommerz page.
     *
     * Later (OrderPaymentService):
     *   success / ipn  -> payment_status = 'paid', confirmed_order + 1, row in all_transactions
     *   fail / cancel / 20 min timeout -> stock goes back, item returns to the cart
     */
    public function store(Request $request, Cart $cart)
    {
        $user = $request->user('web');
        if (! is_string($user->phone) || ! preg_match('/^01[3-9][0-9]{8}$/D', $user->phone)) {
            return redirect()->route('user.profile')->withErrors([
                'phone' => 'পেমেন্টের আগে প্রোফাইলে সঠিক মোবাইল নম্বর সংরক্ষণ করুন।',
            ]);
        }
        $cartId = $cart->id;

        abort_unless((int) $cart->user_id === (int) $user->id, 403);

        $order = DB::transaction(function () use ($user, $cartId) {
            // Double-click guard: cart row lock, ar age-i delete hoye gele null
            $cart = Cart::where('user_id', $user->id)->lockForUpdate()->find($cartId);

            if (! $cart) {
                return null;
            }

            // Listing row lock: duijon ekshathe shesh item nile oversell thekabe
            $food = FoodListing::lockForUpdate()->with('restaurant')->find($cart->food_listing_id);
            $shop = $food?->restaurant;
            if ($food && $shop) {
                $account = User::whereKey($user->id)->where('is_blocked', false)->lockForUpdate()->first();
                $shop = Restaurant::whereKey($shop->id)->lockForUpdate()->first();
                if (! $account) {
                    throw ValidationException::withMessages(['cart' => 'অ্যাকাউন্টটি এখন অর্ডার করতে পারছে না।']);
                }
            }

            if (! $food || ! $shop || $shop->status !== 'approved' || $shop->is_blocked || ! $food->isAvailable()) {
                throw ValidationException::withMessages(['cart' => 'এই আইটেমটি এখন আর পাওয়া যাচ্ছে না।'])
                    ->redirectTo(route('user.cart'));
            }

            if ($cart->quantity > $food->remaining_quantity) {
                throw ValidationException::withMessages([
                    'cart' => "মাত্র {$food->remaining_quantity}টি অবশিষ্ট আছে, কার্টে পরিমাণ কমিয়ে নিন।",
                ])->redirectTo(route('user.cart'));
            }

            $cart->setRelation('foodListing', $food);
            $p = $cart->pricing();
            $commissionPercent = $p['commission_percent'];
            $commissionAmount = $p['commission_amount'];

            // SSLCommerz does not accept less than 10 BDT
            if ($p['advance'] < $commissionAmount || $p['pay_now'] > 500000) {
                throw ValidationException::withMessages(['cart' => 'অগ্রিম কমিশনের চেয়ে কম বা gateway সীমার বেশি হতে পারবে না।']);
            }

            // Minimum order amount = admin setting 'minimum_online_payment'
            if ($p['below_minimum']) {
                $minText = rtrim(rtrim(number_format($p['minimum_online'], 2, '.', ''), '0'), '.');
                throw ValidationException::withMessages([
                    'cart' => 'ন্যূনতম অর্ডার ৳' . $minText . '। এর কম মূল্যের অর্ডার করা যায় না, পরিমাণ বাড়িয়ে নিন।',
                ])->redirectTo(route('user.cart'));
            }

            if ($p['pay_now'] < OrderPaymentService::MIN_GATEWAY_AMOUNT) {
                throw ValidationException::withMessages([
                    'cart' => 'অনলাইনে ন্যূনতম ৳' . OrderPaymentService::MIN_GATEWAY_AMOUNT . ' পরিশোধ করতে হয়। অর্ডারের মোট মূল্য এর চেয়ে কম হওয়ায় এই অর্ডারটি করা যাচ্ছে না, পরিমাণ বাড়িয়ে নিন।',
                ])->redirectTo(route('user.cart'));
            }

            $order = Order::create([
                'savings_snapshot_known' => true,
                'original_unit_price' => $food->original_price,
                'savings_amount' => max(0, Money::minor($food->original_price) - Money::minor($p['unit_price'])) * $cart->quantity / 100,
                'commission_percent' => $commissionPercent,
                'commission_amount' => $commissionAmount,
                'pickup_code' => Order::generatePickupCode($shop->id),
                'user_id' => $user->id,
                'customer_phone' => $user->phone,
                'restaurant_id' => $shop->id,
                'food_listing_id' => $food->id,
                'food_name' => $food->name,
                'food_image' => $food->image_url,
                'quantity' => $cart->quantity,
                'unit_price' => $p['unit_price'],
                'subtotal' => $p['subtotal'],
                'advance_percent' => $p['advance_percent'],
                'advance_amount' => $p['advance'],
                'due_amount' => $p['due'],
                'payment_status' => 'pending',
                'status' => 'confirmed',
                'pickup_date' => $food->pickup_date,
                'pickup_start_time' => $food->pickup_start_time,
                'pickup_end_time' => $food->pickup_end_time,
            ]);

            $this->payments->assignTransactionId($order);

            // Reserve the stock now. confirmed_order is increased only when the payment succeeds.
            $food->decrement('remaining_quantity', $cart->quantity);
            /* update status */
            $food->syncStockStatus();

            // Ei item cart theke jabe (payment fail hole abar cart-e fire ashbe)
            $cart->delete();

            return $order;
        }, 3);

        if (! $order) {
            return redirect()->route('user.cart');
        }

        try {
            $gatewayUrl = $this->payments->startGateway($order, $user);
        } catch (RuntimeException) {
            // Gateway could not be reached / refused the request: undo the reservation
            $this->payments->release($order, 'failed');

            return redirect()->route('user.cart')
                ->withErrors(['cart' => 'পেমেন্ট শুরু করা যায়নি। আবার চেষ্টা করুন।']);
        }

        return redirect()->away($gatewayUrl);
    }
}
