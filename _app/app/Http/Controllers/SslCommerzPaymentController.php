<?php

namespace App\Http\Controllers;

use App\Library\SslCommerz\SslCommerzNotification;
use App\Models\Order;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SSLCommerz callbacks. The payment itself is started in User\CheckoutController@store.
 *
 *   POST /success  browser comes back after paying   (must be excluded from CSRF)
 *   POST /fail     payment failed                    (must be excluded from CSRF)
 *   POST /cancel   customer pressed cancel           (must be excluded from CSRF)
 *   POST /ipn      server-to-server notification     (must be excluded from CSRF)
 *
 * The browser POST comes from another site, so the session cookie is not sent with it.
 * These routes never log customers in. The protected destination verifies ownership after login.
 */
class SslCommerzPaymentController extends Controller
{
    public function __construct(private OrderPaymentService $payments) {}

    public function success(Request $request)
    {
        $order = $this->orderFromRequest($request);

        if (! $order || ! $this->payments->tokenIsValid($order, $request->query('t'))) {
            return redirect()->route('user.home');
        }

        if (! in_array($order->payment_status, ['paid', 'refund_due'], true)
            || $order->transaction()->whereNull('store_amount')->exists()) {
            $gateway = $this->validatedPayment($request, $order);

            if (! $gateway) {
                // Not confirmed (yet). If money was taken, the IPN will confirm it a moment later.
                // Callback URLs never authenticate a customer. Protected destinations require their own login.

                return redirect()->route('user.cart')->withErrors([
                    'cart' => 'পেমেন্ট যাচাই করা যায়নি। টাকা কেটে থাকলে কিছুক্ষণ পর "আমার অর্ডার" পেজে দেখুন।',
                ]);
            }

            $order = $this->payments->markPaid($order, $gateway, 'success');
        }

        // Callback URLs never authenticate a customer. Protected destinations require their own login.

        if ($order->payment_status === 'refund_due') {
            // Either the item sold out, or the pickup window ended while the customer was paying
            return redirect()->route('user.orders')->withErrors([
                'cart' => 'দুঃখিত, পেমেন্টের সময় আইটেমটি শেষ হয়ে গেছে অথবা পিকআপের সময় পার হয়ে গেছে। আপনার টাকা ফেরত দেওয়া হবে, "আমার অর্ডার" পেজে অর্ডারটি দেখুন ও সাপোর্টে যোগাযোগ করুন।',
            ]);
        }

        return redirect()->route('user.order.success', $order->id);
    }

    public function fail(Request $request)
    {
        return $this->abort($request, 'failed', 'পেমেন্ট ব্যর্থ হয়েছে। আবার চেষ্টা করুন।');
    }

    public function cancel(Request $request)
    {
        return $this->abort($request, 'cancelled', 'আপনি পেমেন্ট বাতিল করেছেন।');
    }

    /**
     * Server-to-server. Safe to receive before or after /success; whichever arrives second changes nothing.
     */
    public function ipn(Request $request)
    {
        $order = $this->orderFromRequest($request);

        if (! $order) {
            return response('invalid transaction', 400);
        }

        if (in_array($order->payment_status, ['paid', 'refund_due'], true)
            && ! $order->transaction()->whereNull('store_amount')->exists()) {
            return response('OK', 200);
        }

        $gateway = $this->validatedPayment($request, $order);

        if (! $gateway) {
            return response('not validated', 400);
        }

        $this->payments->markPaid($order, $gateway, 'ipn');

        return response('OK', 200);
    }

    // ------------------------------------------------------------------

    /** fail + cancel: give the stock/cart item back, then send the customer to the cart */
    private function abort(Request $request, string $paymentStatus, string $message)
    {
        $order = $this->orderFromRequest($request);

        // Anyone can POST /fail with any tran_id, so only a callback URL we issued (token) may release an order
        if (! $order || ! $this->payments->tokenIsValid($order, $request->query('t'))) {
            return redirect()->route('user.home');
        }

        $this->payments->release($order, $paymentStatus); // no-op unless still pending

        $order->refresh();
        // Callback URLs never authenticate a customer. Protected destinations require their own login.

        if ($order->isPaid()) {
            return redirect()->route('user.order.success', $order->id);
        }

        return redirect()->route('user.cart')->withErrors(['cart' => $message]);
    }

    private function orderFromRequest(Request $request): ?Order
    {
        $tranId = $request->input('tran_id');

        if (! is_string($tranId) || $tranId === '' || strlen($tranId) > 30) {
            return null;
        }

        return Order::with('user')->where('transaction_id', $tranId)->first();
    }

    /**
     * Ask SSLCommerz's validation API whether this payment is real.
     * The amount compared is OUR amount from the order row, not the one posted by the browser.
     *
     * @return object|null gateway response (stdClass) when valid, else null
     */
    private function validatedPayment(Request $request, Order $order): ?object
    {
        if (! is_string($request->input('val_id')) || $request->input('val_id') === '' || strlen($request->input('val_id')) > 255) {
            return null;
        }

        try {
            $sslc = app(SslCommerzNotification::class);
            $valid = $sslc->orderValidate($request->all(), $order->transaction_id, $order->payableAmount(), 'BDT');

            if ($valid !== true) {
                Log::warning('SSLCommerz validation rejected', ['order' => $order->id, 'reason' => $sslc->getError()]);

                return null;
            }

            $data = $sslc->getValidationData();
            if (! is_object($data) || ! $this->payments->gatewayMatchesOrder($order, $data)) {
                return null;
            }

            return $data;
        } catch (Throwable $e) {
            Log::error('SSLCommerz validation crashed', ['order' => $order->id]);

            return null;
        }
    }
}
