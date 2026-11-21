<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\AdminPayoutsDataTable;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\RestaurantPayout;
use App\Services\PayoutService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayoutController extends Controller
{
    private const WEEK_OPTIONS = 12;

    public function index(AdminPayoutsDataTable $dataTable)
    {
        // Normal request -> admin.payouts.index, AJAX -> DataTable JSON
        return $dataTable->render('admin.payouts.index', [
            'stats' => $this->stats(),
            'minPayout' => PayoutService::minimumPayout(),
            'weeks' => $this->weekOptions(),
        ]);
    }

    /** "বিস্তারিত দেখুন" modal-er data (JSON) */
    public function show(RestaurantPayout $payout): JsonResponse
    {
        $payout->load(['restaurant', 'admin', 'carriedFrom']);

        $shop = $payout->restaurant;
        [$badge, $label] = AdminPayoutsDataTable::statusMeta($payout);

        $carriedFrom = $payout->carriedFrom
            ->sortBy('week_start')
            ->map(fn (RestaurantPayout $c) => [
                'week' => $c->week_start->format('d M').' – '.$c->week_end->format('d M Y'),
                'amount' => $this->money($c->amount),
            ])
            ->values();

        return response()->json([
            'id' => $payout->id,
            'status' => ['badge' => $badge, 'label' => $label, 'key' => $payout->status],

            'restaurant' => [
                'name' => $shop?->name ?? 'মুছে ফেলা রেস্টুরেন্ট',
                'phone' => $shop?->phone ?: '—',
                'email' => $shop?->email ?: '—',
            ],

            'week' => [
                'label' => $payout->week_start->format('d M').' – '.$payout->week_end->format('d M Y'),
                'pay_from' => $payout->week_start->copy()->addDays(7)->format('d M Y'),
                'pay_to' => $payout->week_start->copy()->addDays(8)->format('d M Y'),
            ],

            'orders' => (int) $payout->orders_count,
            'sales' => $this->money($payout->sales),
            'advance' => $this->money($payout->advance_total),
            'cash' => $this->money($payout->cash_total),
            'commission' => [
                'percent' => rtrim(rtrim(number_format((float) $payout->commission_percent, 2), '0'), '.').'%',
                'amount' => $this->money($payout->commission_amount),
            ],

            'amount' => $this->money($payout->amount),
            'carried_in' => $this->money($payout->carried_in),
            'has_carried' => (float) $payout->carried_in > 0,
            'total' => $this->money($payout->total_amount),
            'minimum' => $this->money($payout->minimum_amount),
            'carried_from' => $carriedFrom,

            // ei record-ta nijei jhule gechhe, porer soptahe jog hobe
            'carried_note' => $payout->isCarried()
                ? ($payout->carried_to_payout_id
                    ? 'এই টাকা পরের সপ্তাহের পেআউটে যোগ হয়ে গেছে (পেআউট #'.$payout->carried_to_payout_id.')।'
                    : 'মোট টাকা ন্যূনতম '.$this->money($payout->minimum_amount).'-এর কম, তাই পরের সপ্তাহের সাথে যোগ হবে।')
                : null,

            'account' => [
                'label' => $payout->payout_method ?: '—',
                'number' => $payout->payout_account_number ?: '—',
                'holder' => $payout->payout_account_holder_name ?: '—',
                'bank' => $payout->payout_bank_name ?: null,
                'branch' => $payout->payout_branch_name ?: null,
                'routing' => $payout->payout_routing_number ?: null,
            ],

            'paid' => $payout->isPaid() ? [
                'at' => $payout->paid_at?->format('d M Y, g:i A'),
                'reference' => $payout->reference ?: '—',
                'by' => $payout->admin?->name ?? '—',
                'note' => $payout->note ?: null,
            ] : null,
        ]);
    }

    /** pending -> paid  (reference / transaction id shoho) */
    public function markPaid(Request $request, RestaurantPayout $payout): JsonResponse
    {
        if (is_string($request->input('reference'))) {
            $request->merge(['reference' => trim($request->input('reference'))]);
        }

        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100', 'unique:restaurant_payouts,reference'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'reference.required' => 'টাকা পাঠানোর রেফারেন্স / ট্রানজেকশন আইডি দিন।',
            'reference.max' => 'রেফারেন্স সর্বোচ্চ ১০০ অক্ষরের হতে পারবে।',
            'reference.unique' => 'এই রেফারেন্স আগেই অন্য পেআউটে ব্যবহার করা হয়েছে।',
            'paid_on.required' => 'পরিশোধের তারিখ দিন।',
            'paid_on.date_format' => 'তারিখের ফরম্যাট ঠিক নয়।',
            'paid_on.before_or_equal' => 'পরিশোধের তারিখ ভবিষ্যতের হতে পারবে না।',
            'note.max' => 'নোট সর্বোচ্চ ২৫৫ অক্ষরের হতে পারবে।',
        ]);

        return DB::transaction(function () use ($payout, $data) {
            $p = RestaurantPayout::lockForUpdate()->findOrFail($payout->id);

            if ($p->status !== 'pending' || (float) $p->total_amount <= 0) {
                return response()->json(['message' => 'এই পেআউট এখন পরিশোধের জন্য প্রস্তুত নয়।'], 422);
            }

            if (\App\Support\StoredStatistics::ledgerError() !== null) {
                return response()->json(['message' => 'পেআউটের হিসাব মিলছে না। আগে ledger:check দিয়ে হিসাব যাচাই করুন।'], 422);
            }

            // freeze-er shomoy account na thakle ekhon-er account theke nei
            if (! $p->payout_account_number) {
                $shop = Restaurant::withTrashed()->find($p->restaurant_id);

                if (! $shop || ! $shop->payout_method_id || ! $shop->payout_account_number) {
                    return response()->json([
                        'message' => 'রেস্টুরেন্টের পেআউট অ্যাকাউন্ট দেওয়া নেই, তাই টাকা পাঠানো যাবে না।',
                    ], 422);
                }

                $p->fill([
                    'payout_method' => app(PayoutService::class)->accountLabel($shop),
                    'payout_method_id' => $shop->payout_method_id,
                    'payout_account_number' => $shop->payout_account_number,
                    'payout_account_holder_name' => $shop->payout_account_holder_name,
                    'payout_bank_name' => $shop->payout_bank_name,
                    'payout_branch_name' => $shop->payout_branch_name,
                    'payout_routing_number' => $shop->payout_routing_number,
                ]);
            }

            $date = Carbon::createFromFormat('Y-m-d', $data['paid_on'])->setTimeFrom(now());

            // soptah sesh howar age (ba taka dewar shomoy-er age) paid dewa jabe na
            if ($date->toDateString() < $p->week_end->copy()->addDay()->toDateString()) {
                return response()->json(['message' => 'সপ্তাহ শেষ হওয়ার আগের তারিখে পরিশোধ দেখানো যাবে না।'], 422);
            }

            $p->forceFill([
                'status' => 'paid',
                'paid_at' => $date,
                'paid_by' => Auth::guard('admin')->id(),
                'reference' => $data['reference'],
                'note' => $data['note'] ?? null,
            ])->save();

            return response()->json([
                'message' => 'পেআউট পরিশোধ সম্পন্ন হিসেবে চিহ্নিত করা হয়েছে।',
                'stats' => $this->stats(),
            ]);
        });
    }

    /** Bhul tick dile tule newa (paid -> pending) */
    public function undoPaid(RestaurantPayout $payout): JsonResponse
    {
        return response()->json(['message' => 'পরিশোধের রেকর্ড মুছতে পারবেন না। সংশোধনের জন্য হিসাব যাচাই করুন; আবার টাকা পাঠাবেন না।'], 422);
    }

    /** Scheduler miss korle admin nije bondho soptaher payout generate korte parbe */
    public function generate(Request $request, PayoutService $service): JsonResponse
    {
        $data = $request->validate([
            'week' => ['required', 'date_format:Y-m-d'],
        ], [
            'week.required' => 'সপ্তাহ বেছে নিন।',
            'week.date_format' => 'সপ্তাহের ফরম্যাট ঠিক নয়।',
        ]);

        $start = PayoutService::weekStart(Carbon::createFromFormat('Y-m-d', $data['week']));

        // soptah sesh na hole hishab final noy
        if ($start->copy()->addDays(7)->greaterThan(now())) {
            return response()->json(['message' => 'এই সপ্তাহ এখনও শেষ হয়নি, তাই হিসাব চূড়ান্ত করা যাবে না।'], 422);
        }

        $created = $service->generateForWeek($start);

        return response()->json([
            'message' => $created > 0
                ? "{$created}টি নতুন পেআউট তৈরি হয়েছে।"
                : 'নতুন কোনো পেআউট তৈরি হয়নি (আগেই তৈরি হয়েছে বা কোনো অর্ডার নেই)।',
            'stats' => $this->stats(),
        ]);
    }

    private function stats(): array
    {
        $s = DB::table('platform_statistics')->where('id', 1)->first();
        $row = (object) ['pending_amount' => $s->payout_pending_total, 'pending_count' => $s->payout_pending_count, 'carried_amount' => $s->payout_carried_total, 'carried_count' => $s->payout_carried_count, 'paid_amount' => $s->payout_paid_total,
            'paid_month' => RestaurantPayout::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('total_amount')];

        return [
            'pending_amount' => $this->money($row->pending_amount),
            'pending_count' => number_format((int) $row->pending_count),
            'carried_amount' => $this->money($row->carried_amount),
            'carried_count' => number_format((int) $row->carried_count),
            'paid_amount' => $this->money($row->paid_amount),
            'paid_month' => $this->money($row->paid_month),
        ];
    }

    /** Filter dropdown: shesh ~12 ti bondho soptah [Shukrobar Y-m-d => label] */
    private function weekOptions(): array
    {
        $last = PayoutService::weekStart()->subWeek(); // shesh bondho soptah
        $out = [];

        foreach (range(0, self::WEEK_OPTIONS - 1) as $i) {
            $s = $last->copy()->subWeeks($i);

            $out[$s->toDateString()] = $s->format('d M').' – '.$s->copy()->addDays(6)->format('d M Y');
        }

        return $out;
    }

    private function money(float|int|string|null $n): string
    {
        return '৳'.number_format((float) $n, 2);
    }
}
