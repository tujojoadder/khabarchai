<?php

namespace App\Services;

use App\Library\SslCommerz\SslCommerzNotification;
use App\Models\AllTransaction;
use App\Models\Cart;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Everything about an order's SSLCommerz payment lives here, so the checkout,
 * the gateway callbacks (success / fail / cancel / ipn) and the expiry command
 * all change stock and payment state in exactly one way.
 *
 * Order.payment_status:  pending -> paid
 *                                 -> failed | cancelled | expired   (stock + cart given back)
 *                        refund_due  (money received but the order cannot be fulfilled:
 *                                     item sold out meanwhile OR pickup window already over)
 */
class OrderPaymentService
{
    /** SSLCommerz rejects anything below 10 BDT */
    public const MIN_GATEWAY_AMOUNT = 10.00;

    /** A pending payment older than this is released by orders:expire-pending */
    public const PENDING_MINUTES = 20;


    // ------------------------------------------------------------------
    // Callback token: fail/cancel callbacks are plain POSTs from the browser,
    // so anybody could post any tran_id. The token is part of the callback URL
    // we hand to SSLCommerz, and proves the URL was issued by us for this order.
    // ------------------------------------------------------------------
    public function callbackToken(Order $order): string
    {
        return hash_hmac('sha256', $order->id.'|'.$order->transaction_id, (string) config('app.key'));
    }

    public function tokenIsValid(Order $order, mixed $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals($this->callbackToken($order), $token);
    }

    /** Unique id sent to SSLCommerz (max 30 chars) */
    public function assignTransactionId(Order $order): void
    {
        $order->transaction_id = 'UB'.$order->id.'T'.now()->format('ymdHis');
        $order->save();
    }

    // ------------------------------------------------------------------
    // 1) Start the payment: returns the SSLCommerz hosted-page URL
    // ------------------------------------------------------------------
    public function startGateway(Order $order, User $user): string
    {
        $phone = $order->customer_phone ?: $user->phone;
        if (! is_string($phone) || ! preg_match('/^01[3-9][0-9]{8}$/D', $phone)) {
            throw new RuntimeException('customer_phone_required');
        }
        if (! $order->customer_phone) {
            $order->customer_phone = $phone;
            $order->save();
        }
        $base = rtrim((string) config('app.url'), '/');
        $query = '?'.http_build_query(['o' => $order->id, 't' => $this->callbackToken($order)]);

        $post = [
            // Amount comes from the frozen order advance, never from the browser; no gateway surcharge.
            'total_amount' => number_format($order->payableAmount(), 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $order->transaction_id,

            'success_url' => $base.'/success'.$query,
            'fail_url' => $base.'/fail'.$query,
            'cancel_url' => $base.'/cancel'.$query,
            'ipn_url' => $base.'/ipn',

            'cus_name' => $user->name,
            'cus_email' => $user->email,
            'cus_add1' => 'N/A',
            'cus_add2' => '',
            'cus_city' => 'Dhaka',
            'cus_state' => '',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $phone,
            'cus_fax' => '',

            // Pickup order: nothing is shipped, but SSLCommerz still wants these fields
            'shipping_method' => 'NO',
            'num_of_item' => max(1, (int) $order->quantity),
            'ship_name' => $user->name,
            'ship_add1' => 'N/A',
            'ship_city' => 'Dhaka',
            'ship_state' => 'Dhaka',
            'ship_postcode' => '1000',
            'ship_country' => 'Bangladesh',

            'product_name' => Str::limit($order->food_name, 200, ''),
            'product_category' => 'Food',
            'product_profile' => 'general',

            'value_a' => (string) $order->id,
            'value_b' => (string) $user->id,
        ];

        try {
            $sslc = app(SslCommerzNotification::class);
            $response = $sslc->makePayment($post, 'checkout', 'json');
            $data = is_string($response) ? json_decode($response, true) : null;
        } catch (Throwable $e) {
            Log::error('SSLCommerz init crashed', ['order' => $order->id]);
            throw new RuntimeException('gateway_unreachable', 0, $e);
        }

        if (! is_array($data) || strtolower((string) ($data['status'] ?? '')) !== 'success' || empty($data['data'])) {
            Log::error('SSLCommerz init failed', [
                'order' => $order->id,
                'message' => 'Gateway initiation rejected',
            ]);
            throw new RuntimeException('gateway_rejected');
        }

        return (string) $data['data'];
    }

    // ------------------------------------------------------------------
    // 2) Payment validated by SSLCommerz -> order becomes paid.
    //    Called by BOTH success and ipn; whoever comes second changes nothing.
    //
    //    Outcomes:
    //      paid        stock reserved (still from checkout, or re-reserved for a late payment)
    //                  AND pickup window not over yet
    //      refund_due  money received but (a) pickup window is already over, or
    //                  (b) a late payment found the item sold out
    // ------------------------------------------------------------------
    public function gatewayMatchesOrder(Order $order, ?object $gateway): bool
    {
        $amount = $gateway->amount ?? null;
        return $gateway && is_scalar($amount)
            && preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', (string) $amount)
            && \App\Support\Money::minor((string) $amount) === \App\Support\Money::minor($order->payableAmount())
            && ($gateway->currency_type ?? '') === 'BDT'
            && in_array($gateway->status ?? '', ['VALID', 'VALIDATED'], true)
            && (! isset($gateway->tran_id) || $gateway->tran_id === $order->transaction_id);
    }

    public function markPaid(Order $order, ?object $gateway, string $source): Order
    {
        return DB::transaction(function () use ($order, $gateway, $source) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            // All entry points must pass validated gateway data for the frozen charge.
            if (! $this->gatewayMatchesOrder($o, $gateway)) {
                throw new RuntimeException('Validated gateway payment does not match the order.');
            }

            if ($o->payment_status === 'paid' || $o->payment_status === 'refund_due') {
                // A later validated callback can supply the previously unknown fee.
                $storeAmount = $this->storeAmount($gateway, $o);
                if ($storeAmount !== null) {
                    AllTransaction::where('tran_id', $o->transaction_id)->whereNull('store_amount')
                        ->update(['store_amount' => $storeAmount]);
                }
                return $o; // already finalized by the other callback
            }

            $wasPending = $o->payment_status === 'pending';
            $windowOver = $this->pickupWindowOver($o);
            $reserved = false;
            $reason = null;
            $food = $o->food_listing_id ? FoodListing::withTrashed()->lockForUpdate()->find($o->food_listing_id) : null;
            $shop = Restaurant::whereKey($o->restaurant_id)->lockForUpdate()->first();
            $customer = User::whereKey($o->user_id)->lockForUpdate()->first();
            $fulfillable = $food && ! $food->trashed() && ! $food->is_draft
                && $shop && $shop->status === 'approved' && ! $shop->is_blocked
                && $customer && ! $customer->is_blocked
                && (int) $food->restaurant_id === (int) $o->restaurant_id
                && $food->pickup_date && $o->pickup_date
                && $food->pickup_start_time && $o->pickup_start_time
                && $food->pickup_end_time && $o->pickup_end_time
                && $food->pickup_date->toDateString() === $o->pickup_date->toDateString()
                && substr($food->pickup_start_time, 0, 5) === substr($o->pickup_start_time, 0, 5)
                && substr($food->pickup_end_time, 0, 5) === substr($o->pickup_end_time, 0, 5);

            if ((int) ($gateway->risk_level ?? 0) === 1) {
                // Never release food for a gateway-flagged risky transaction.
                $reason = 'gateway_risk_flag';
            } elseif (! $fulfillable) {
                $reason = 'account_or_listing_unavailable';
            } elseif ($windowOver) {
                $reason = 'pickup_window_over';
            } elseif ($wasPending) {
                // Normal case: stock is still reserved from checkout.
                $reserved = true;
            } else {
                // Late payment (order was already released as failed/cancelled/expired): try to reserve again.
                if ($food->remaining_quantity >= $o->quantity) {
                    $food->decrement('remaining_quantity', $o->quantity);
                    $food->syncStockStatus();
                    $reserved = true;
                } else {
                    $reason = 'sold_out';
                }
            }

            $this->recordTransaction($o, $gateway, $source);

            if ($reserved) {
                $o->forceFill([
                    'payment_status' => 'paid',
                    'status' => 'confirmed',
                    'paid_at' => now(),
                    'payment_method' => Str::limit((string) ($gateway->card_type ?? ''), 50, '') ?: null,
                ])->save();

                if ($o->food_listing_id) {
                    FoodListing::withTrashed()->whereKey($o->food_listing_id)->increment('confirmed_order');
                }
            } else {
                // Order cannot be fulfilled: pickup window ended while paying, or sold out meanwhile.
                // Keep the record, admin must refund. If the stock was still reserved from checkout, give it back.
                if ($wasPending) {
                    $this->restoreStock($o);
                }

                $o->forceFill([
                    'payment_status' => 'refund_due',
                    'status' => 'cancelled',
                    'paid_at' => now(),
                    'payment_method' => Str::limit((string) ($gateway->card_type ?? ''), 50, '') ?: null,
                ])->save();

                Log::warning('SSLCommerz payment received for an order that cannot be fulfilled, refund needed', [
                    'order' => $o->id,
                    'tran' => $o->transaction_id,
                    'reason' => $reason,
                ]);
            }

            return $o;
        }, 3);
    }

    // ------------------------------------------------------------------
    // 3) Payment failed / cancelled / expired -> give stock and cart item back
    //    Only a still-pending order can be released (idempotent).
    // ------------------------------------------------------------------
    public function release(Order $order, string $paymentStatus = 'failed'): bool
    {
        if (! in_array($paymentStatus, ['failed', 'cancelled', 'expired'], true)) {
            throw new \InvalidArgumentException('Invalid payment release status.');
        }
        return DB::transaction(function () use ($order, $paymentStatus) {
            $o = Order::lockForUpdate()->find($order->id);

            if (! $o || $o->payment_status !== 'pending') {
                return false;
            }

            if ($o->food_listing_id) {
                $food = $this->restoreStock($o);

                // Put the item back into the cart so the customer can try again
                if ($food && ! $food->trashed()) {
                    $cart = Cart::firstOrNew(['user_id' => $o->user_id, 'food_listing_id' => $o->food_listing_id]);
                    $cart->quantity = min(99, ($cart->exists ? (int) $cart->quantity : 0) + (int) $o->quantity);
                    $cart->save();
                }
            }

            $o->forceFill(['payment_status' => $paymentStatus, 'status' => 'cancelled'])->save();

            return true;
        }, 3);
    }

    /** Release every payment still pending after $minutes. Returns how many were released. */
    public function expirePending(int $minutes = self::PENDING_MINUTES): int
    {
        $released = 0;

        Order::where('payment_status', 'pending')
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->chunkById(100, function ($orders) use (&$released) {
                foreach ($orders as $order) {
                    if ($this->release($order, 'expired')) {
                        $released++;
                    }
                }
            });

        return $released;
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    /**
     * Has the order's pickup window already ended? Uses the pickup snapshot saved on the order row.
     * Missing or malformed snapshots cannot be fulfilled safely.
     */
    public function pickupWindowOver(Order $order): bool
    {
        if (! $order->pickup_date || ! $order->pickup_end_time) {
            return true;
        }

        try {
            $end = Carbon::parse(Carbon::parse($order->pickup_date)->format('Y-m-d').' '.$order->pickup_end_time);
        } catch (Throwable) {
            return true;
        }

        return $end->lessThanOrEqualTo(now());
    }

    /**
     * Give the order's quantity back to the listing (capped at the listing's original quantity).
     * Must be called inside a DB transaction. Returns the listing (or null).
     */
    private function restoreStock(Order $order): ?FoodListing
    {
        if (! $order->food_listing_id) {
            return null;
        }

        $food = FoodListing::withTrashed()->lockForUpdate()->find($order->food_listing_id);

        if ($food) {
            $food->remaining_quantity = min((int) $food->quantity, (int) $food->remaining_quantity + (int) $order->quantity);
            $food->save();
            // update status
            $food->syncStockStatus();
        }

        return $food;
    }

    // ------------------------------------------------------------------
    // all_transactions row for a successful payment
    // ------------------------------------------------------------------
    private function recordTransaction(Order $order, ?object $gw, string $source): void
    {
        $tranDate = null;
        if (! empty($gw->tran_date)) {
            try {
                $tranDate = Carbon::parse($gw->tran_date);
            } catch (Throwable) {
                $tranDate = null;
            }
        }

        AllTransaction::updateOrCreate(
            ['tran_id' => $order->transaction_id],
            [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'restaurant_id' => $order->restaurant_id,
                'val_id' => $gw->val_id ?? null,
                'bank_tran_id' => $gw->bank_tran_id ?? null,
                'status' => $gw->status ?? 'VALID',
                'amount' => $order->payableAmount(),
                'store_amount' => $this->storeAmount($gw, $order),
                'currency' => 'BDT',
                'card_type' => $gw->card_type ?? null,
                'card_no' => ! empty($gw->card_no) ? '****'.substr(preg_replace('/\D/', '', (string) $gw->card_no), -4) : null,
                'card_brand' => $gw->card_brand ?? null,
                'card_issuer' => $gw->card_issuer ?? null,
                'card_issuer_country' => $gw->card_issuer_country ?? null,
                'risk_level' => isset($gw->risk_level) ? (int) $gw->risk_level : null,
                'risk_title' => $gw->risk_title ?? null,
                'tran_date' => $tranDate,
                'source' => $source,
                'gateway_response' => $gw ? array_intersect_key((array) $gw, array_flip(['status', 'tran_id', 'bank_tran_id', 'amount', 'store_amount', 'currency_type', 'tran_date', 'card_type', 'card_brand', 'risk_level', 'risk_title'])) : null,
            ]
        );
    }

    private function storeAmount(?object $gateway, Order $order): ?string
    {
        $value = $gateway->store_amount ?? null;
        if (! is_scalar($value) || ! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', (string) $value)) {
            return null;
        }
        $minor = \App\Support\Money::minor((string) $value);

        return $minor <= \App\Support\Money::minor($order->payableAmount())
            ? number_format($minor / 100, 2, '.', '') : null;
    }
}
