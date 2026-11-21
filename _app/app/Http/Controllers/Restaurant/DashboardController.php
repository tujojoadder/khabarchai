<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\FoodListing;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $shop = Auth::guard('restaurant')->user();

        // ---------- আজকের অর্ডার (শুধু paid, আজকের পিকআপ) ----------
        $statusMap = [
            'confirmed' => ['পিকআপ বাকি', 'badge-pending'],
            'collected' => ['সম্পন্ন', 'badge-completed'],
            'no_show' => ['আসেননি', 'badge-expired'],
        ];

        $todaysOrders = Order::query()
            ->with('user:id,name')
            ->where('restaurant_id', $shop->id)
            ->where('payment_status', 'paid')
            ->where('pickup_date', today()->toDateString())
            ->orderBy('pickup_start_time')
            ->orderBy('id')
            ->limit(6)->get()
            ->map(function (Order $o) use ($statusMap) {
                [$label, $class] = $statusMap[$o->status] ?? [$o->status, 'badge-pending'];

                return [
                    'customer' => $o->user?->name ?? 'কাস্টমার',
                    'code' => $o->pickup_code,
                    'summary' => $o->food_name.' ×'.$o->quantity,
                    'time' => Carbon::parse($o->pickup_start_time)->format('g:i A'),
                    'photo' => FoodListing::resolveImageUrl($o->food_image),
                    'label' => $label,
                    'class' => $class,
                    'done' => $o->status === 'collected',
                ];
            });

        $daily = DB::table('daily_order_statistics')->where('restaurant_id', $shop->id)->where('day', today()->toDateString())->first();
        $ordersTotal = (int) ($daily->orders_count ?? 0);
        $ordersPending = (int) ($daily->ongoing_count ?? 0);
        $todaysOrders = $todaysOrders->take(6);

        // ---------- চালু লিস্টিং ----------
        $activeListings = FoodListing::query()
            ->where('restaurant_id', $shop->id)
            ->where('is_draft', false)
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->where(function ($q) {
                $q->whereDate('pickup_date', '>', today())
                    ->orWhere(function ($q) {
                        $q->where('pickup_date', today()->toDateString())
                            ->where('pickup_end_time', '>=', now()->format('H:i:s'));
                    });
            })
            ->orderBy('pickup_date')
            ->orderBy('pickup_end_time')
            ->limit(5)
            ->get()
            ->map(function (FoodListing $f) {
                $qty = max(1, (int) $f->quantity);
                $sold = min($qty, max(0, $qty - (int) $f->remaining_quantity));
                $pct = (int) round($sold / $qty * 100);

                return [
                    'name' => $f->name,
                    'photo' => FoodListing::resolveImageUrl($f->image_url),
                    'left' => $f->remaining_quantity,
                    'total' => $f->quantity,
                    'old' => (float) $f->original_price,
                    'new' => (float) $f->discounted_price,
                    'pct' => $pct,
                    'color' => $pct <= 50 ? 'var(--primary, #1f7a4d)' : ($pct <= 80 ? '#e0a31b' : 'var(--clay, #c8553d)'),
                ];
            });

        // ---------- গত ৭ দিনের আয় (পেআউট পেজের মতো একই হিসাব) ----------
        $from = today()->subDays(6);

        $perDay = DB::table('daily_order_statistics')
            ->where('restaurant_id', $shop->id)
            ->whereBetween('day', [$from->toDateString(), today()->toDateString()])
            ->pluck('sales_total', 'day');

        $short = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহ', 'শুক্র', 'শনি'];

        $weekChart = collect(range(0, 6))->map(function ($i) use ($from, $perDay, $short) {
            $date = $from->copy()->addDays($i);

            return [
                'label' => $date->isToday() ? 'আজ' : $short[$date->dayOfWeek],
                'amount' => round((float) ($perDay[$date->toDateString()] ?? 0), 2),
                'today' => $date->isToday(),
            ];
        });

        $max = (float) $weekChart->max('amount');
        $weekChart = $weekChart->map(function ($d) use ($max) {
            $d['pct'] = $max > 0 ? max(6, (int) round($d['amount'] / $max * 100)) : 4;

            return $d;
        });

        return view('restaurant.dashboard', compact(
            'shop',
            'todaysOrders',
            'ordersTotal',
            'ordersPending',
            'activeListings',
            'weekChart'
        ));
    }
}
