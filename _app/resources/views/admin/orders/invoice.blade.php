<!DOCTYPE html>
<html lang="bn">

<head>
    <meta name="robots" content="noindex, nofollow">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ইনভয়েস #{{ $order->id }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Noto Sans Bengali", "Hind Siliguri", system-ui, -apple-system, "Segoe UI", sans-serif;
            color: #1f2933;
            background: #f3f4f6;
            margin: 0;
            padding: 24px;
        }

        .sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #fff;
            padding: 36px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
        }

        .head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 1.5rem;
            margin: 0 0 4px;
        }

        .muted {
            color: #6b7280;
            font-size: .88rem;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 22px;
        }

        .grid h4 {
            margin: 0 0 6px;
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #6b7280;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        th,
        td {
            padding: 10px 8px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: .93rem;
        }

        th {
            background: #f9fafb;
            font-size: .8rem;
            color: #6b7280;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .totals {
            margin-left: auto;
            width: 320px;
        }

        .totals div {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
        }

        .totals .grand {
            border-top: 2px solid #1f2933;
            margin-top: 4px;
            padding-top: 10px;
            font-weight: 700;
        }

        .pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 600;
            background: #dcfce7;
            color: #166534;
        }

        .foot {
            margin-top: 28px;
            padding-top: 14px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
        }

        .actions {
            max-width: 780px;
            margin: 0 auto 14px;
            text-align: right;
        }

        .actions button {
            padding: 8px 18px;
            border: 0;
            border-radius: 6px;
            background: #1f2933;
            color: #fff;
            font-size: .9rem;
            cursor: pointer;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .sheet {
                box-shadow: none;
                border-radius: 0;
                max-width: none;
                padding: 0;
            }

            .actions {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="actions"><button type="button" onclick="window.print()">প্রিন্ট করুন</button></div>

    <div class="sheet">
        <div class="head">
            <div>
                <h1>{{ config('app.name') }}</h1>
                <div class="muted">ইনভয়েস</div>
            </div>
            <div style="text-align:right">
                <div><strong>ইনভয়েস নং: INV-{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
                <div class="muted">অর্ডার তারিখ: {{ $order->created_at?->format('d M Y, g:i A') }}</div>
                <div class="muted">পরিশোধ: {{ $order->paid_at?->format('d M Y, g:i A') }}</div>
            </div>
        </div>

        <div class="grid">
            <div>
                <h4>কাস্টমার</h4>
                <div><strong>{{ $customer?->name ?? 'মুছে ফেলা কাস্টমার' }}</strong></div>
                <div class="muted">{{ $customer?->email }}</div>
                @if ($customer?->phone)
                    <div class="muted">{{ $customer->phone }}</div>
                @endif
            </div>
            <div>
                <h4>রেস্টুরেন্ট</h4>
                <div><strong>{{ $shop?->name ?? 'মুছে ফেলা রেস্টুরেন্ট' }}</strong></div>
                <div class="muted">{{ $shop?->address }}</div>
                @if ($shop?->phone)
                    <div class="muted">{{ $shop->phone }}</div>
                @endif
            </div>
            <div>
                <h4>পিকআপ</h4>
                <div>{{ $order->pickupWindowLabel() }}</div>
                <div class="muted">পিকআপ কোড: {{ $order->pickup_code }}</div>
            </div>
            <div>
                <h4>পেমেন্ট</h4>
                <div>{{ $order->payment_method ?: 'অনলাইন' }}</div>
                <div class="muted">ট্রানজেকশন: {{ $order->transaction_id }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>বিবরণ</th>
                    <th class="num">একক মূল্য</th>
                    <th class="num">পরিমাণ</th>
                    <th class="num">মোট</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $order->food_name }}</td>
                    <td class="num">৳ {{ number_format((float) $order->unit_price, 2) }}</td>
                    <td class="num">{{ $order->quantity }}</td>
                    <td class="num">৳ {{ number_format((float) $order->subtotal, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="totals">
            <div><span>মোট মূল্য</span><span>৳ {{ number_format((float) $order->subtotal, 2) }}</span></div>
            <div><span>অনলাইনে অগ্রিম ({{ (int) $order->advance_percent }}%)</span>
                <span>৳ {{ number_format((float) $order->advance_amount, 2) }}</span>
            </div>
            <div class="grand">
                <span>{{ $order->status === 'collected' ? 'পিকআপে নগদে পরিশোধিত' : 'পিকআপে প্রদেয়' }}</span>
                <span>৳ {{ number_format((float) $order->due_amount, 2) }}</span>
            </div>
        </div>

        <div style="margin-top:14px">
            @if ($order->status === 'collected')
                <span class="pill">পিকআপ সম্পন্ন</span>
            @elseif ($order->status === 'no_show')
                <span class="pill" style="background:#fee2e2;color:#991b1b">মিস পিকআপ</span>
            @else
                <span class="pill" style="background:#dbeafe;color:#1e40af">পিকআপ বাকি</span>
            @endif
        </div>

        <div class="foot muted">ধন্যবাদ! এটি একটি কম্পিউটার-জেনারেটেড ইনভয়েস।</div>
    </div>

    @if (request()->boolean('print'))
        <script>
            window.addEventListener('load', () => setTimeout(() => window.print(), 300));
        </script>
    @endif
</body>

</html>
