<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantPayout;
use App\Models\RestaurantPayoutMethod;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Weekly payout hishab.
 *
 *  Soptah   : Shukrobar 00:00  ->  Brihoshpotibar 23:59   (pickup_date diye dhora hoy)
 *  Taka dewa: pore-r Shukrobar / Shonibar
 *
 *  Kon order gonay : payment_status = paid  AND  status = collected | no_show
 *    collected -> restaurant-er bikri = subtotal   (advance online-e, baki due dokane nogod)
 *    no_show   -> kew nite ashe ni, advance ferot hoy na, tai bikri = advance_amount
 *
 *  Restaurant platform theke pabe = (online advance) - (commission)
 *  Commission = sum of order snapshots: the order-time setting applied to food subtotal for collected AND no_show.
 *  Gateway costs are borne only by the platform.
 *  Unassigned older settled orders join the next generated closed week.
 *
 *  MINIMUM PAYOUT (SiteSetting 'minimum_payout_amount', default 500):
 *    (ei soptaher net + ager jhule thaka taka)  >= minimum  -> status 'pending'  (admin pay korbe)
 *    (ei soptaher net + ager jhule thaka taka)  <  minimum  -> status 'carried'  (porer soptahe jog hobe)
 *    Carry hoy chain-e: 'carried' record porer soptaher record-e carried_to_payout_id diye bandha thake.
 */
class PayoutService
{
    public const COUNTED_STATUSES = ['collected', 'no_show'];

    /** $at jei soptahe pore, shei soptaher Shukrobar 00:00 */
    public static function weekStart(?Carbon $at = null): Carbon
    {
        return ($at ? $at->copy() : now())->startOfWeek(Carbon::FRIDAY)->startOfDay();
    }

    public static function commissionPercent(): float
    {
        return SiteSetting::commissionPercent();
    }

    public static function minimumPayout(): float
    {
        return max(0, (float) SiteSetting::get('minimum_payout_amount', 500));
    }

    /** Ei soptaher (settled) order-er hishab, live DB theke */
    public function summarize(int $restaurantId, Carbon $weekStart, bool $unassigned = false, ?array $onlyIds = null, ?int $payoutId = null): array
    {
        $end = $weekStart->copy()->addDays(6);

        $row = null;
        if ($unassigned || $onlyIds !== null || $payoutId !== null) {
            $row = Order::query()
                ->where('restaurant_id', $restaurantId)
                ->when($onlyIds !== null, fn ($q) => $q->whereIn('id', $onlyIds))
                ->where('payment_status', 'paid')
                ->whereIn('status', self::COUNTED_STATUSES)
                ->when($payoutId !== null, fn ($q) => $q->where('restaurant_payout_id', $payoutId), fn ($q) => $q->when($unassigned, fn ($q) => $q->whereNull('restaurant_payout_id')->where('pickup_date', '<=', $end->toDateString()), fn ($q) => $q->whereBetween('pickup_date', [$weekStart->toDateString(), $end->toDateString()])))
                ->selectRaw("
                COUNT(*) AS orders_count,
                COALESCE(SUM(commission_amount), 0) AS frozen_commission,
                COALESCE(SUM(subtotal), 0) AS commission_base,
                COALESCE(SUM(subtotal * commission_percent), 0) AS weighted_rate,
                COALESCE(SUM(CASE WHEN status = 'collected' THEN subtotal ELSE advance_amount END), 0) AS sales,
                COALESCE(SUM(advance_amount), 0) AS advance_total,
                COALESCE(SUM(CASE WHEN status = 'collected' THEN due_amount ELSE 0 END), 0) AS cash_total,
                COALESCE(SUM(CASE WHEN status = 'collected' THEN 1 ELSE 0 END), 0) AS collected_count,
                COALESCE(SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END), 0) AS no_show_count
            ")
                ->first();
        }

        if (! $unassigned && $onlyIds === null && $payoutId === null) {
            $row = DB::table('daily_order_statistics')->where('restaurant_id', $restaurantId)
                ->whereBetween('day', [$weekStart->toDateString(), $end->toDateString()])
                ->selectRaw('COALESCE(SUM(collected_count+no_show_count),0) AS orders_count, COALESCE(SUM(collected_count),0) AS collected_count, COALESCE(SUM(no_show_count),0) AS no_show_count, COALESCE(SUM(sales_total),0) AS sales, COALESCE(SUM(settled_advance_total),0) AS advance_total, COALESCE(SUM(cash_total),0) AS cash_total, COALESCE(SUM(commission_total),0) AS frozen_commission, COALESCE(SUM(commission_base_total),0) AS commission_base, COALESCE(SUM(weighted_rate_total),0) AS weighted_rate')->first();
        }
        $percent = (float) $row->commission_base > 0
            ? round((float) $row->weighted_rate / (float) $row->commission_base, 2)
            : self::commissionPercent();
        $sales = round((float) $row->sales, 2);
        $advance = round((float) $row->advance_total, 2);
        $commission = round((float) $row->frozen_commission, 2);
        if ($advance < $commission) {
            throw new \RuntimeException('Advance does not cover frozen commission; review legacy orders before payout.');
        }

        return [
            'orders_count' => (int) $row->orders_count,
            'collected_count' => (int) $row->collected_count,
            'no_show_count' => (int) $row->no_show_count,
            'sales' => $sales,
            'advance_total' => $advance,
            'cash_total' => round((float) $row->cash_total, 2),
            'commission_percent' => $percent,
            'commission_amount' => $commission,
            'payable' => max(0, round($advance - $commission, 2)),
        ];
    }

    /** Ei soptahe paid kintu ekhono pickup hoyni emon order (nile advance hishabe jog hobe) */
    public function pending(int $restaurantId, Carbon $weekStart): array
    {
        $end = $weekStart->copy()->addDays(6);

        $row = DB::table('daily_order_statistics')->where('restaurant_id', $restaurantId)->whereBetween('day', [$weekStart->toDateString(), $end->toDateString()])
            ->selectRaw('COALESCE(SUM(ongoing_count),0) AS c, COALESCE(SUM(pending_advance_total),0) AS adv')->first();

        return ['count' => (int) $row->c, 'advance' => round((float) $row->adv, 2)];
    }

    /** Freeze kora record-ke summarize()-er moto shape-e ano */
    public function fromRecord(RestaurantPayout $r): array
    {
        return [
            'orders_count' => (int) $r->orders_count,
            'sales' => (float) $r->sales,
            'advance_total' => (float) $r->advance_total,
            'cash_total' => (float) $r->cash_total,
            'commission_percent' => (float) $r->commission_percent,
            'commission_amount' => (float) $r->commission_amount,
            'payable' => (float) $r->amount,
            'carried_in' => (float) $r->carried_in,
            'total' => (float) $r->total_amount,
        ];
    }

    /**
     * Ekhono jhule thaka (minimum-er niche) taka — restaurant dashboard-e
     * "ager soptah theke jog hobe ৳X" dekhate kaje lagbe.
     */
    public function carriedBalance(int $restaurantId, ?Carbon $beforeWeek = null): float
    {
        return round((float) $this->unsettledCarried($restaurantId, $beforeWeek)->sum('total_amount'), 2);
    }

    /** "bKash •••8821" (account na thakle null) */
    public function accountLabel(Restaurant $shop): ?string
    {
        if (! $shop->payout_method_id || ! $shop->payout_account_number) {
            return null;
        }

        $method = RestaurantPayoutMethod::withTrashed()->find($shop->payout_method_id);
        $name = ($method?->is_bank && $shop->payout_bank_name)
            ? $shop->payout_bank_name
            : ($method?->name ?? 'অ্যাকাউন্ট');

        $number = preg_replace('/\s+/', '', (string) $shop->payout_account_number);

        return $name.' •••'.substr($number, -4);
    }

    /** Je 'carried' record-gulo ekhono kothao jog hoyni (ager soptahgulo theke) */
    private function unsettledCarried(int $restaurantId, ?Carbon $beforeWeek = null)
    {
        return RestaurantPayout::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'carried')
            ->whereNull('carried_to_payout_id')
            ->when($beforeWeek, fn ($q) => $q->where('week_start', '<', $beforeWeek->toDateString()));
    }

    /**
     * Ekta bondho soptaher hishab freeze kore restaurant_payouts-e rakhe.
     * Age thekei record thakle chhoy na (idempotent). Returns notun record-er songkha.
     *
     * Logic (prottek restaurant-er jonno):
     *   total = ei soptaher net + ager jhule thaka taka
     *   total >= minimum -> 'pending'  (admin pay korbe)
     *   total <  minimum -> 'carried'  (porer soptahe jog hobe)
     */
    public function generateForWeek(Carbon $weekStart): int
    {
        $weekStart = self::weekStart($weekStart);
        if ($weekStart->copy()->addWeek()->isFuture()) {
            throw new \InvalidArgumentException('Cannot generate an open week.');
        }
        $end = $weekStart->copy()->addDays(6);
        $minimum = self::minimumPayout();

        // 1) ei soptahe order ache emon restaurant
        $withOrders = Order::query()
            ->where('payment_status', 'paid')
            ->whereIn('status', self::COUNTED_STATUSES)
            ->whereNull('restaurant_payout_id')
            ->whereDate('pickup_date', '<=', $end->toDateString())
            ->distinct()
            ->select('restaurant_id');

        // 2) order nai kintu ager soptahr taka jhule ache -- tader-o ei soptahe hishab hobe,
        //    na hole oi taka kokhono pay hobe na
        $withCarry = RestaurantPayout::query()
            ->where('status', 'carried')
            ->whereNull('carried_to_payout_id')
            ->where('week_start', '<', $weekStart->toDateString())
            ->distinct()
            ->select('restaurant_id');

        $ids = DB::query()->fromSub($withOrders->toBase()->union($withCarry->toBase()), 'eligible')->lazyById(200, 'restaurant_id');
        $created = 0;

        foreach ($ids as $eligible) {
            $restaurantId = (int) $eligible->restaurant_id;

            $created += DB::transaction(function () use ($restaurantId, $weekStart, $end, $minimum) {
                // Serialize generation across all weeks for this restaurant.
                Restaurant::withTrashed()->whereKey($restaurantId)->lockForUpdate()->firstOrFail();
                // Age thekei record thakle chhoy na
                $exists = RestaurantPayout::query()
                    ->where('restaurant_id', $restaurantId)
                    ->where('week_start', $weekStart->toDateString())
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    return 0;
                }

                // Claim rows atomically in SQL, without loading every order ID into PHP memory.
                $record = RestaurantPayout::create(['restaurant_id' => $restaurantId, 'week_start' => $weekStart->toDateString(), 'week_end' => $end->toDateString(), 'status' => 'building']);
                Order::where('restaurant_id', $restaurantId)->where('payment_status', 'paid')->whereIn('status', self::COUNTED_STATUSES)
                    ->whereNull('restaurant_payout_id')->where('pickup_date', '<=', $end->toDateString())->update(['restaurant_payout_id' => $record->id]);
                $s = $this->summarize($restaurantId, $weekStart, false, null, $record->id);
                $shop = Restaurant::withTrashed()->find($restaurantId);

                $carried = $this->unsettledCarried($restaurantId, $weekStart)->lockForUpdate()->get();
                $carriedIn = round((float) $carried->sum('total_amount'), 2);
                $total = round($s['payable'] + $carriedIn, 2);

                // Pathanor moto kichu nai
                if ($total <= 0 && $s['orders_count'] === 0) {
                    $record->delete();

                    return 0;
                }

                $record->forceFill([
                    'restaurant_id' => $restaurantId,
                    'week_start' => $weekStart->toDateString(),
                    'week_end' => $end->toDateString(),
                    'orders_count' => $s['orders_count'],
                    'sales' => $s['sales'],
                    'advance_total' => $s['advance_total'],
                    'cash_total' => $s['cash_total'],
                    'commission_percent' => $s['commission_percent'],
                    'commission_amount' => $s['commission_amount'],
                    'amount' => $s['payable'],
                    'carried_in' => $carriedIn,
                    'total_amount' => $total,
                    'minimum_amount' => $minimum,
                    'status' => $total == 0 ? 'settled' : ($total >= $minimum ? 'pending' : 'carried'),
                    'payout_method' => $shop ? $this->accountLabel($shop) : null,
                    'payout_method_id' => $shop?->payout_method_id,
                    'payout_account_number' => $shop?->payout_account_number,
                    'payout_account_holder_name' => $shop?->payout_account_holder_name,
                    'payout_bank_name' => $shop?->payout_bank_name,
                    'payout_branch_name' => $shop?->payout_branch_name,
                    'payout_routing_number' => $shop?->payout_routing_number,
                ])->save();

                // Ager jhule thaka record-gulo ekhon ei record-e mishe gelo
                // (ei record-er total_amount-e tader taka ager-i dhora ache)
                if ($carried->isNotEmpty()) {
                    RestaurantPayout::whereIn('id', $carried->pluck('id'))
                        ->update(['carried_to_payout_id' => $record->id]);
                }

                return 1;
            }, 3);
        }

        return $created;
    }
}
