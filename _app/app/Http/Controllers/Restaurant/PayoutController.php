<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantPayout;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayoutController extends Controller
{
    private const HISTORY_WEEKS = 8;

    public function index(PayoutService $payouts)
    {
        $shop = Auth::guard('restaurant')->user();

        // ---- Cholti soptah: Shukrobar 00:00 -> Brihoshpotibar 23:59 ----
        $weekStart = PayoutService::weekStart();
        $weekEnd = $weekStart->copy()->addDays(6);
        $payFrom = $weekStart->copy()->addDays(7);  // pore-r Shukrobar
        $payTo = $weekStart->copy()->addDays(8);  // pore-r Shonibar

        $current = $payouts->summarize($shop->id, $weekStart);
        $pending = $payouts->pending($shop->id, $weekStart);

        // ---- Ager soptah(gulo) theke jhule thaka taka (minimum-er niche chhilo) ----
        $carriedIn = $payouts->carriedBalance($shop->id, $weekStart);
        $currentTotal = round($current['payable'] + $carriedIn, 2);

        // ---- Shesh 7 diner bikri (pickup_date onujayi) ----
        $from = today()->subDays(6);

        $perDay = DB::table('daily_order_statistics')
            ->where('restaurant_id', $shop->id)
            ->whereBetween('day', [$from->toDateString(), today()->toDateString()])
            ->pluck('sales_total', 'day');

        $short = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহ', 'শুক্র', 'শনি'];
        $full = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

        $days = collect(range(0, 6))->map(function ($i) use ($from, $perDay, $short, $full) {
            $date = $from->copy()->addDays($i);

            return [
                'label' => $date->isToday() ? 'আজ' : $short[$date->dayOfWeek],
                'full' => $full[$date->dayOfWeek],
                'amount' => round((float) ($perDay[$date->toDateString()] ?? 0), 2),
                'today' => $date->isToday(),
            ];
        });

        $maxDay = (float) $days->max('amount');
        $days = $days->map(function ($d) use ($maxDay) {
            $d['height'] = $maxDay > 0 ? max(6, (int) round($d['amount'] / $maxDay * 100)) : 4;

            return $d;
        });
        $bestDay = $maxDay > 0 ? $days->sortByDesc('amount')->first() : null;

        // ---- Aager bondho soptah-gulo (freeze kora record thakle seta, na hole live hishab) ----
        $records = RestaurantPayout::where('restaurant_id', $shop->id)
            ->where('week_start', '>=', $weekStart->copy()->subWeeks(self::HISTORY_WEEKS)->toDateString())
            ->get()
            ->keyBy(fn ($r) => $r->week_start->toDateString());

        $history = collect(range(1, self::HISTORY_WEEKS))->map(function ($i) use ($weekStart, $records, $payouts, $shop) {
            $start = $weekStart->copy()->subWeeks($i);
            $record = $records->get($start->toDateString());
            $sum = $record ? $payouts->fromRecord($record) : $payouts->summarize($shop->id, $start);
            if (! $record) {
                $remaining = DB::table('daily_order_statistics')->where('restaurant_id', $shop->id)->whereBetween('day', [$start->toDateString(), $start->copy()->addDays(6)->toDateString()])->selectRaw('COALESCE(SUM(unassigned_orders_count),0) AS c, COALESCE(SUM(unassigned_payout_total),0) AS amount')->first();
                $sum['orders_count'] = (int) $remaining->c;
                $sum['payable'] = (float) $remaining->amount;
            }

            // record nai AR order-o nai -> ei soptah dekhabo na
            // (record thakle dekhabo, karon shudhu "ager jhule thaka taka"-r soptahe order 0 hote pare)
            if (! $record && $sum['orders_count'] === 0) {
                return null;
            }

            return [
                'start' => $start,
                'end' => $start->copy()->addDays(6),
                'payFrom' => $start->copy()->addDays(7),
                'payTo' => $start->copy()->addDays(8),
                'orders' => $sum['orders_count'],
                // record thakle ager jhule asha taka soho moto, na hole live hishab
                'amount' => $record ? $sum['total'] : $sum['payable'],
                'weekNet' => $sum['payable'],                 // shudhu ei soptaher net
                'carriedIn' => $record ? $sum['carried_in'] : 0, // ager soptah theke ashа
                'paid' => (bool) $record?->isPaid(),
                'settled' => $record?->status === 'settled',
                'paidAt' => $record?->paid_at,
                'method' => $record?->payout_method,
                // minimum-er niche chhilo, porer soptahe jog hoyeche
                'carried' => (bool) $record?->isCarried(),
                'merged' => (bool) ($record?->isCarried() && $record->carried_to_payout_id),
            ];
        })->filter()->values();

        // minimum check ekhon (ei soptah + ager jhule thaka) diye hobe
        $minPayout = PayoutService::minimumPayout();
        $belowMin = $currentTotal > 0 && $currentTotal < $minPayout;
        $shortfall = max(0, $minPayout - $currentTotal);

        return view('restaurant.payouts.index', [
            'shop' => $shop,
            'accountLabel' => $payouts->accountLabel($shop),
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'payFrom' => $payFrom,
            'payTo' => $payTo,
            'current' => $current,
            'pending' => $pending,
            'days' => $days,
            'bestDay' => $bestDay,
            'history' => $history,
            'allPayouts' => RestaurantPayout::where('restaurant_id', $shop->id)->orderByDesc('week_start')->paginate(15),
            'minPayout' => $minPayout,
            'belowMin' => $belowMin,
            'shortfall' => $shortfall,
            // notun
            'carriedIn' => $carriedIn,
            'currentTotal' => $currentTotal,
        ]);
    }

    public function withdraw(Request $request)
    {
        // Payout ekhon soptahik (Shukrobar-Shonibar) auto, alada withdraw lage na
        return back()->with('success', 'পেআউট সাপ্তাহিকভাবে তৈরি হয়। আলাদা withdrawal প্রয়োজন নেই; পেআউটের বর্তমান অবস্থা এই পেজে দেখুন।');
    }
}
