<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    public function daily(string $from, string $to)
    {
        return DB::table('daily_order_statistics')->where('restaurant_id', 0)->whereBetween('day', [$from, $to])
            ->selectRaw('day, SUM(orders_count) AS orders_count, SUM(food_sales_total) AS sales, SUM(commission_total) AS commission, SUM(cash_total) AS cash, SUM(settled_advance_total) AS advance')
            ->groupBy('day')->orderByDesc('day');
    }

    public function period(string $from, string $to): array
    {
        $s = DB::table('daily_order_statistics')->where('restaurant_id', 0)->whereBetween('day', [$from, $to])
            ->selectRaw('COALESCE(SUM(orders_count),0) AS orders_count, COALESCE(SUM(food_sales_total),0) AS sales, COALESCE(SUM(commission_total),0) AS commission, COALESCE(SUM(cash_total),0) AS cash, COALESCE(SUM(advance_total),0) AS advance, COALESCE(SUM(refund_due_total),0) AS refund_due, COALESCE(SUM(refunded_total),0) AS refunded')->first();
        $fees = DB::table('all_transactions AS t')->join('orders AS o', 'o.id', '=', 't.order_id')->whereBetween('o.pickup_date', [$from, $to])
            ->selectRaw('COALESCE(SUM(IF(t.store_amount IS NULL,0,t.amount-t.store_amount)),0) AS fees, COALESCE(SUM(IF(t.store_amount IS NULL,1,0)),0) AS unknown')->first();

        return [
            'পরিশোধিত অর্ডার (সংখ্যা)' => $s->orders_count,
            'সংগৃহীত খাবারের মূল্য' => $s->sales,
            'অর্ডারের অনলাইন অগ্রিম' => $s->advance,
            'দোকানে সংগ্রহযোগ্য নগদ (সম্পন্ন অর্ডার)' => $s->cash,
            'নিষ্পত্তিকৃত কমিশন' => $s->commission,
            'একই অর্ডারগুলোর জানা gateway charge' => $fees->fees,
            'Gateway charge অজানা (সংখ্যা)' => $fees->unknown,
            'কমিশন থেকে জানা gateway charge বাদে (চূড়ান্ত লাভ নয়)' => (\App\Support\Money::minor($s->commission) - \App\Support\Money::minor($fees->fees)) / 100,
            'রিফান্ড বাকি' => $s->refund_due,
            'রিফান্ড সম্পন্ন' => $s->refunded,
        ];
    }

    public function restaurants(string $from, string $to)
    {
        return DB::table('daily_order_statistics AS d')->join('restaurants AS r', 'r.id', '=', 'd.restaurant_id')
            ->whereBetween('d.day', [$from, $to])->selectRaw('r.id, r.name, SUM(d.orders_count) AS orders_count, SUM(d.food_sales_total) AS sales, SUM(d.commission_total) AS commission, SUM(d.settled_advance_total-d.commission_total) AS payable')
            ->groupBy('r.id', 'r.name')->orderByDesc('sales')->orderBy('r.id');
    }

    public function metrics(): array
    {
        $s = DB::table('platform_statistics')->where('id', 1)->first();

        return [
            'মোট পরিশোধিত অর্ডার' => $s->orders_count,
            'পরিশোধিত অর্ডারের অনলাইন অগ্রিম' => $s->advance_total,
            'পিকআপ বাকি অর্ডারের অগ্রিম' => $s->pending_advance_total,
            'সংগৃহীত অর্ডারের দোকানে নগদ অংশ' => $s->cash_total,
            'খাবারের মূল্য (সংগৃহীত অর্ডার)' => $s->food_sales_total,
            'নিষ্পত্তিকৃত অর্ডারের কমিশন' => $s->commission_total,
            'Gateway charge (সংরক্ষিত লেনদেন)' => $s->gateway_fee_total,
            'Gateway charge অজানা (লেনদেন সংখ্যা)' => $s->unknown_fee_count,
            'কমিশন থেকে সব সংরক্ষিত gateway charge বাদে (চূড়ান্ত লাভ নয়)' => round((float) $s->commission_total - (float) $s->gateway_fee_total, 2),
            'রিফান্ড বাকি' => $s->refund_due_total, 'রিফান্ড সম্পন্ন' => $s->refunded_total,
            'পেআউট বাকি' => $s->payout_pending_total, 'পরবর্তী সপ্তাহে বহন' => $s->payout_carried_total, 'পেআউট সম্পন্ন' => $s->payout_paid_total,
            'পেআউটে এখনও যুক্ত হয়নি (নিষ্পত্তিকৃত অর্ডার)' => $s->unassigned_payout_total,
        ];
    }
}
