<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $now = now();
        $today = $now->copy()->startOfDay();
        $refundSince = $now->copy()->subDays(7);

        // Today's orders plus unresolved refunds from the rolling last seven days.
        $orders = $request->user('web')->orders()
            ->with('restaurant:id,name,user_name,address')
            ->whereIn('payment_status', ['paid', 'refund_due'])
            ->where('created_at', '<=', $now)
            ->where(function ($query) use ($today, $refundSince) {
                $query->where('created_at', '>=', $today)
                    ->orWhere(function ($refund) use ($refundSince) {
                        $refund->where('payment_status', 'refund_due')
                            ->whereNull('refunded_at')
                            ->where('created_at', '>=', $refundSince);
                    });
            })
            ->orderByDesc('id')->get();

        return view('user.order.index', compact('orders'));
    }

    public function success(Request $request, int $id)
    {
        // Nijer order chhara onner-ta dekha jabe na
        $order = $request->user('web')->orders()
            ->with('restaurant:id,name,user_name,address')
            ->findOrFail($id);

        // Taka kete gele kintu order fulfil na hole: orders page-e pathai (okhane refund note thakbe)
        if ($order->payment_status === 'refund_due') {
            return redirect()->route('user.orders')
                ->withErrors(['cart' => 'এই অর্ডারটি সম্পন্ন করা যায়নি। আপনার টাকা ফেরত দেওয়া হবে।']);
        }

        // Payment sompurno na hole success page dekhano jabe na
        if (! $order->isPaid()) {
            return redirect()->route('user.cart')
                ->withErrors(['cart' => 'এই অর্ডারের পেমেন্ট সম্পন্ন হয়নি।']);
        }

        return view('user.order.success-order', compact('order'));
    }
}
