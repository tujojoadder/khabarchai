<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /** MarkNoShowOrders-er sathe mil: pickup shesh hoyar por koto minute porjonto 'collected' kora jay */
    private const GRACE_MINUTES = Order::PICKUP_GRACE_MINUTES;

    /**
     * Ajker (pickup_date = aj) shob PAID order, shudhu ei restaurant-er.
     * pending/failed/cancelled/expired/refund_due restaurant-er kache order-i noy, tai dekhano hoy na.
     */
    public function index(Request $request)
    {
        $date = today()->toDateString();
        $shop = Auth::guard('restaurant')->user();

        $base = fn () => Order::with('user:id,name')->where('restaurant_id', $shop->id)->where('payment_status', 'paid')->where('pickup_date', $date);
        $pages = $request->only(['tab', 'upcoming_page', 'done_page', 'missed_page']);
        $upcomingOrders = $base()->where('status', 'confirmed')->orderBy('id')->paginate(25, ['*'], 'upcoming_page')->appends($pages);
        $doneOrders = $base()->where('status', 'collected')->orderByDesc('id')->paginate(25, ['*'], 'done_page')->appends($pages);
        $noShowOrders = $base()->where('status', 'no_show')->orderByDesc('id')->paginate(25, ['*'], 'missed_page')->appends($pages);

        return view('restaurant.orders', [
            'shop' => $shop,
            'date' => $date,
            'upcomingOrders' => $upcomingOrders,
            'doneOrders' => $doneOrders,
            'noShowOrders' => $noShowOrders,
            // pickup-e dokane customer-er kach theke koto taka nite hobe (shob upcoming order-er due)
            'dueTotal' => (float) (DB::table('daily_order_statistics')->where('restaurant_id', $shop->id)->where('day', $date)->value('pending_cash_due_total') ?? 0),
        ]);
    }

    /**
     * Pickup code mile gele order 'collected' hoy.
     *
     * POST code (required), order_id (optional: card theke verify korle shei order-e-i limit kora hoy)
     * Shudhu nijer restaurant-er, ajker, paid + confirmed order-er moddhe khoja hoy.
     */
    public function collect(Request $request): JsonResponse
    {
        $shop = Auth::guard('restaurant')->user();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'order_id' => ['nullable', 'integer'],
        ], [
            'code.required' => 'পিকআপ কোড লিখুন।',
        ]);

        $typed = $this->normalize($data['code']);

        if ($typed === '') {
            return $this->fail('পিকআপ কোড লিখুন।');
        }

        // Accept the explicit prefix, or a bare suffix for both new and legacy orders.
        $codes = strlen($typed) > 4 && preg_match('/^(KC|UC|UB)(.+)$/', $typed, $parts)
            ? [$parts[1].'-'.$parts[2]]
            : [$typed, 'KC-'.$typed, 'UC-'.$typed, 'UB-'.$typed];

        $find = function (string $status) use ($shop, $data, $codes) {
            return Order::query()
                ->with('user:id,name')
                ->where('restaurant_id', $shop->id)
                ->where('payment_status', 'paid')
                ->where('status', $status)
                ->whereBetween('pickup_date', [today()->subDay()->toDateString(), today()->toDateString()])
                ->when($data['order_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
                ->whereIn('pickup_code', $codes)->limit(2)->get();
        };

        $matches = $find('confirmed');

        if ($matches->isEmpty()) {
            return $this->fail(
                $find('collected')->isNotEmpty()
                    ? 'এই কোডের অর্ডারটি আগেই নেওয়া হয়ে গেছে।'
                    : 'কোডটি মেলেনি। কাস্টমারের অ্যাপের কোডটি আবার দেখে লিখুন।'
            );
        }

        // Duita order-er code ekdom ek holey (khub-i birol) ager card theke verify korte hobe
        if ($matches->count() > 1) {
            return $this->fail('একই কোডে একাধিক অর্ডার পাওয়া গেছে। অর্ডার কার্ডের "পিকআপ কোড যাচাই" বাটন থেকে যাচাই করুন।');
        }

        /** @var Order $order */
        $order = $matches->first();

        if ($order->pickupStartsAt()->isFuture()) {
            return $this->fail('এই অর্ডারের পিকআপের সময় এখনও শুরু হয়নি।');
        }

        if (now()->greaterThanOrEqualTo($order->pickupEndsAt()->addMinutes(self::GRACE_MINUTES))) {
            return $this->fail('এই অর্ডারের সংগ্রহের সময় শেষ হয়ে গেছে।');
        }

        // Atomic: dui jon ekshathe verify korle ekbar-i hobe
        $updated = Order::query()
            ->whereKey($order->id)
            ->where('restaurant_id', $shop->id)
            ->where('payment_status', 'paid')
            ->where('status', 'confirmed')
            ->update(['status' => 'collected', 'collected_at' => now()]);

        if (! $updated) {
            return $this->fail('এই কোডের অর্ডারটি আগেই নেওয়া হয়ে গেছে।');
        }

        return response()->json([
            'message' => 'পিকআপ নিশ্চিত হয়েছে।',
            'order_id' => $order->id,
            'customer' => $order->user?->name ?? 'কাস্টমার',
            'food' => $order->food_name.' × '.$order->quantity,
            'due' => (float) $order->due_amount,
        ]);
    }

    /** "ub-ab c234" => "UBABC234" */
    private function normalize(string $value): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $value));
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 422);
    }
}
