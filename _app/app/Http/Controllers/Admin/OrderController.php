<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\AdminOrdersDataTable;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(AdminOrdersDataTable $dataTable)
    {
        // Normal request -> admin.orders.index, AJAX -> DataTable JSON
        return $dataTable->render('admin.orders.index', ['stats' => $this->stats()]);
    }

    /** "বিস্তারিত দেখুন" modal-er data */
    public function show(Order $order): JsonResponse
    {
        $this->loadRelations($order);

        $user = $order->user;
        $shop = $order->restaurant;
        $tx = $order->transaction;

        [$payBadge, $payLabel] = AdminOrdersDataTable::paymentMeta((string) $order->payment_status, $order->isRefunded());
        [$statBadge, $statLabel] = AdminOrdersDataTable::statusMeta($order);

        return response()->json([
            'id' => $order->id,
            'code' => $order->pickup_code,
            'image' => $order->imageSrc(),
            'food' => $order->food_name,
            'quantity' => (int) $order->quantity,
            'unit_price' => $this->money($order->unit_price),
            'subtotal' => $this->money($order->subtotal),
            'advance_percent' => (int) $order->advance_percent,
            'advance' => $this->money($order->advance_amount),
            'due' => $this->money($order->due_amount),
            'status' => ['badge' => $statBadge, 'label' => $statLabel],
            'payment' => [
                'badge' => $payBadge,
                'label' => $payLabel,
                'method' => $order->payment_method ?: '—',
                'tran_id' => $order->transaction_id ?: '—',
                'paid_at' => $order->paid_at?->format('d M Y, g:i A') ?: '—',
            ],
            'gateway' => $tx ? [
                'amount' => $this->money($tx->amount),
                'store_amount' => $tx->store_amount === null ? 'অজানা' : $this->money($tx->store_amount),
                'charge' => $tx->store_amount === null ? 'অজানা' : $this->money((\App\Support\Money::minor($tx->amount) - \App\Support\Money::minor($tx->store_amount)) / 100),
                'risk' => (int) $tx->risk_level === 1 ? 'ঝুঁকিপূর্ণ পেমেন্ট — খাবার দেওয়া যাবে না; রিফান্ড প্রয়োজন' : 'Gateway risk flag নেই',
                'status' => $tx->status,
                'bank_tran_id' => $tx->bank_tran_id ?: '—',
                'card_type' => $tx->card_type ?: '—',
                'source' => $tx->source ?: '—',
            ] : null,
            'customer' => [
                'name' => $user?->name ?? 'মুছে ফেলা কাস্টমার',
                'email' => $user?->email ?: '—',
                'phone' => $user?->phone ?: '—',
                'location' => $user
                    ? ($user->locations()->where('is_default', true)->value('address') ?: '—')
                    : '—',
            ],
            'restaurant' => [
                'name' => $shop?->name ?? 'মুছে ফেলা রেস্টুরেন্ট',
                'phone' => $shop?->phone ?: '—',
                'address' => $shop?->address ?: '—',
            ],
            'pickup' => $order->pickupWindowLabel(),
            'refund' => [
                'applicable' => $order->payment_status === 'refund_due',
                'done' => $order->isRefunded(),
                'amount' => $this->money($tx?->amount ?? $order->advance_amount),
                'date' => $order->refunded_at?->format('d M Y'),
                'reference' => $order->refund_reference ?: '—',
            ],
            'timeline' => $this->timeline($order),
            'invoice_url' => $order->payment_status === 'paid'
                ? route('admin.orders.invoice', ['order' => $order->id, 'print' => 1])
                : null,
        ]);
    }

    /** Refund dewa hoye gele "tick" — reference + tarikh shoho */
    public function markRefunded(Request $request, Order $order): JsonResponse
    {
        if (is_string($request->input('reference'))) {
            $request->merge(['reference' => trim($request->input('reference'))]);
        }

        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100', 'unique:orders,refund_reference'],
            'refunded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'reference.required' => 'রিফান্ডের রেফারেন্স / ট্রানজেকশন আইডি দিন।',
            'reference.max' => 'রেফারেন্স সর্বোচ্চ ১০০ অক্ষরের হতে পারবে।',
            'reference.unique' => 'এই রেফারেন্স আগেই অন্য অর্ডারে ব্যবহার করা হয়েছে।',
            'refunded_on.required' => 'রিফান্ডের তারিখ দিন।',
            'refunded_on.date_format' => 'তারিখের ফরম্যাট ঠিক নয়।',
            'refunded_on.before_or_equal' => 'রিফান্ডের তারিখ ভবিষ্যতের হতে পারবে না।',
        ]);

        return DB::transaction(function () use ($order, $data) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if ($o->payment_status !== 'refund_due') {
                return response()->json(['message' => 'এই অর্ডারে রিফান্ডের প্রয়োজন নেই।'], 422);
            }

            if ($o->refunded_at) {
                return response()->json(['message' => 'এই অর্ডারের রিফান্ড আগেই সম্পন্ন করা হয়েছে।'], 422);
            }

            // tarikh thik thakle-o shomoy ekhon-er dhore rakhi
            $date = Carbon::createFromFormat('Y-m-d', $data['refunded_on'])->setTimeFrom(now());

            if ($o->paid_at && $date->toDateString() < $o->paid_at->toDateString()) {
                return response()->json(['message' => 'রিফান্ডের তারিখ পেমেন্টের তারিখের আগে হতে পারবে না।'], 422);
            }

            $o->forceFill([
                'is_refund_payed' => true,
                'refunded_at' => $date,
                'refund_reference' => $data['reference'],
                'refunded_by' => Auth::guard('admin')->id(),
            ])->save();

            return response()->json([
                'message' => 'রিফান্ড সম্পন্ন হিসেবে চিহ্নিত করা হয়েছে।',
                'stats' => $this->stats(),
            ]);
        });
    }

    /** Bhul tick dile tule newa */
    public function undoRefund(Order $order): JsonResponse
    {
        return response()->json(['message' => 'পরিশোধের রেকর্ড মুছতে পারবেন না। সংশোধনের জন্য হিসাব যাচাই করুন; আবার টাকা পাঠাবেন না।'], 422);
    }

    /** Printable invoice (new tab). Shudhu paid order-er jonno. */
    public function invoice(Order $order)
    {
        abort_unless($order->payment_status === 'paid', 404);

        $this->loadRelations($order);

        return view('admin.orders.invoice', [
            'order' => $order,
            'customer' => $order->user,
            'shop' => $order->restaurant,
            'tx' => $order->transaction,
        ]);
    }

    private function loadRelations(Order $order): void
    {
        // User soft-delete hole-o purano order-e naam dekhano jabe
        $order->load([
            'user' => fn ($q) => $q->withTrashed(),
            'restaurant',
            'transaction',
        ]);
    }

    private function stats(): array
    {
        $row = DB::table('platform_statistics')->where('id', 1)->first();

        return ['total' => number_format($row->orders_count + $row->refund_count + $row->refunded_count), 'ongoing' => number_format($row->ongoing_count), 'collected' => number_format($row->collected_count), 'no_show' => number_format($row->no_show_count), 'refund_due' => number_format($row->refund_count)];
    }

    /** Order-er ekta shohoj timeline (done = hoye gechhe) */
    private function timeline(Order $o): array
    {
        $fmt = fn ($d) => $d?->format('d M, g:i A');

        $steps = [
            ['title' => 'অর্ডার প্লেসড', 'time' => $fmt($o->created_at), 'done' => true],
        ];

        $money = $this->money($o->advance_amount);

        if (in_array($o->payment_status, ['paid', 'refund_due'], true)) {
            $steps[] = ['title' => "অগ্রিম পরিশোধিত ({$money})", 'time' => $fmt($o->paid_at), 'done' => true];
        } elseif ($o->payment_status === 'pending') {
            $steps[] = ['title' => 'পেমেন্টের অপেক্ষায়', 'time' => null, 'done' => false];
        } else {
            [, $label] = AdminOrdersDataTable::paymentMeta((string) $o->payment_status);
            $steps[] = ['title' => "পেমেন্ট সম্পন্ন হয়নি ({$label})", 'time' => null, 'done' => false];
        }

        if ($o->payment_status === 'refund_due') {
            $steps[] = ['title' => 'অর্ডার সম্পন্ন করা যায়নি — কাস্টমারকে রিফান্ড দিতে হবে', 'time' => null, 'done' => true];

            if ($o->refunded_at) {
                $steps[] = [
                    'title' => 'রিফান্ড দেওয়া হয়েছে (রেফ: '.$o->refund_reference.')',
                    'time' => $o->refunded_at->format('d M Y'),
                    'done' => true,
                ];
            }
        } elseif ($o->payment_status === 'paid') {
            $steps[] = match ($o->status) {
                'collected' => ['title' => 'পিকআপ সম্পন্ন (কোড মিলেছে)', 'time' => $fmt($o->collected_at), 'done' => true],
                'no_show' => ['title' => 'মিস পিকআপ — অগ্রিম ফেরতযোগ্য নয়', 'time' => $fmt($o->pickupEndsAt()), 'done' => true],
                default => ['title' => 'পিকআপের অপেক্ষায়', 'time' => $o->pickupWindowLabel(), 'done' => false],
            };
        }

        return $steps;
    }

    private function money(float|int|string|null $n): string
    {
        return '৳'.number_format((float) $n, 2);
    }
}
