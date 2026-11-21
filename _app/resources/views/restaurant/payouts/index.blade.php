@extends('restaurant.layouts.app')

@section('title', 'আয় ও পেআউট')
@section('meta_description', 'সাপ্তাহিক আয়, কমিশন ও পেআউটের হিসাব।')

@php
    $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $months = [
        'জানুয়ারি',
        'ফেব্রুয়ারি',
        'মার্চ',
        'এপ্রিল',
        'মে',
        'জুন',
        'জুলাই',
        'আগস্ট',
        'সেপ্টেম্বর',
        'অক্টোবর',
        'নভেম্বর',
        'ডিসেম্বর',
    ];
    $d = fn($c) => $c->day . ' ' . $months[$c->month - 1];
    // "5 – 11 সেপ্টেম্বর" অথবা "29 আগস্ট – 4 সেপ্টেম্বর"
    $range = fn($a, $b) => $a->month === $b->month
        ? $a->day . ' – ' . $b->day . ' ' . $months[$b->month - 1]
        : $d($a) . ' – ' . $d($b);

    $weekLabel = $range($weekStart, $weekEnd);
    $payLabel = $range($payFrom, $payTo);
@endphp

@push('styles')
    <style>
        /* সপ্তাহের চক্র: শুক্র → বৃহস্পতি, টাকা পরের শুক্র–শনি */
        .pay-cycle {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .pay-cycle .box {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 12px 14px;
        }

        .pay-cycle .box small {
            display: block;
            color: var(--ink-faint);
            font-size: .74rem;
            margin-bottom: 3px;
        }

        .pay-cycle .box b {
            font-size: .92rem;
            color: var(--ink);
        }

        .pay-cycle .box span {
            display: block;
            font-size: .76rem;
            color: var(--ink-soft);
            margin-top: 2px;
        }

        .pay-cycle .box.pay {
            background: var(--primary-tint);
            border-color: var(--primary-tint-2);
        }

        .pay-cycle .box.pay b {
            color: var(--primary-dark);
        }

        /* হিসাবের সারি */
        .calc-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            padding: 9px 0;
            font-size: .88rem;
        }

        .calc-row+.calc-row {
            border-top: 1px dashed var(--border);
        }

        .calc-row .k {
            color: var(--ink-soft);
        }

        .calc-row .k small {
            display: block;
            color: var(--ink-faint);
            font-size: .74rem;
        }

        .calc-row .v {
            font-weight: 600;
            color: var(--ink);
            white-space: nowrap;
        }

        .calc-row .v.minus {
            color: var(--clay);
        }

        .calc-row .v.plus {
            color: var(--primary-dark);
        }

        .calc-row.total {
            border-top: 2px solid var(--border-strong);
            margin-top: 4px;
            padding-top: 13px;
        }

        .calc-row.total .k {
            color: var(--ink);
            font-weight: 700;
        }

        .calc-row.total .v {
            color: var(--primary-dark);
            font-size: 1.15rem;
            font-weight: 700;
        }

        .pay-hint {
            margin-top: 12px;
            padding: 9px 12px;
            border-radius: var(--radius-xs);
            background: var(--amber-tint);
            color: var(--amber-dark);
            font-size: .8rem;
        }

        .pay-hint.info {
            background: var(--primary-tint);
            color: var(--primary-dark);
        }

        .pay-warn {
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: var(--radius-xs);
            background: rgba(255, 255, 255, .14);
            color: #fff;
            font-size: .8rem;
        }

        .pay-warn a {
            color: #fff;
            text-decoration: underline;
            font-weight: 600;
        }

        .pay-empty {
            text-align: center;
            padding: 26px 10px;
            color: var(--ink-faint);
            font-size: .86rem;
        }
    </style>
@endpush

@section('topbar')
    <div>
        <h5>আয় ও পেআউট</h5>
        <div class="sub">চলতি সপ্তাহ: {{ $weekLabel }}</div>
    </div>
    <div class="d-flex align-items-center gap-3">
        
        <a href="{{ route('restaurant.profile.index') }}"><img class="avatar-chip"
                src="{{ \App\Models\FoodListing::resolveResturantImageUrl($shop->logo_url) }}" alt="দোকানের ছবি"></a>
    </div>
@endsection

@section('mobile_brand')
    <div class="brand">আয় ও পেআউট<small>চলতি সপ্তাহ: {{ $weekLabel }}</small></div>
@endsection

@section('content')

    {{-- ===== এই সপ্তাহের পেআউট (আগের জমা টাকাসহ) ===== --}}
    <section class="rest-earn-hero">
        <div class="lbl">এই সপ্তাহের পেআউট</div>
        <div class="amt">{{ $money($currentTotal) }}</div>

        @if ($carriedIn > 0)
            <div class="note">
                এই সপ্তাহ {{ $money($current['payable']) }} + আগের সপ্তাহ থেকে জমা {{ $money($carriedIn) }}
            </div>
        @endif

        @if ($belowMin)
            <div class="note">
                ন্যূনতম পেআউট সীমা {{ $money($minPayout) }}। আগের জমাসহ মোট পেআউট এর চেয়ে কম হলে
                এটি পরবর্তী সপ্তাহের সঙ্গে যোগ হবে। মোট পেআউট {{ $money($minPayout) }} বা তার বেশি হলেই
                টাকা জমা দেওয়া হবে।
            </div>
        @else
            <div class="note">জমা হবে পরের শুক্র–শনিবার
                ({{ $payLabel }}){{ $accountLabel ? ', ' . $accountLabel . '-এ' : '' }}</div>
        @endif

        @unless ($accountLabel)
            <div class="pay-warn">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>পেআউট অ্যাকাউন্ট দেওয়া নেই।
                <a href="{{ route('restaurant.profile.index') }}">প্রোফাইলে যোগ করুন</a>
            </div>
        @endunless

        @if ($belowMin)
            <div class="pay-warn">
                <i class="fa-solid fa-circle-info me-1"></i>ন্যূনতম সীমায় পৌঁছাতে আরও
                {{ $money($shortfall) }} প্রয়োজন।
            </div>
        @endif
    </section>

    {{-- ===== সপ্তাহের চক্র ===== --}}
    <div class="rest-card">
        <div class="pay-cycle">
            <div class="box">
                <small>অর্ডার ধরা হয়</small>
                <b>{{ $weekLabel }}</b>
                <span>শুক্র 12:00 AM – বৃহস্পতি 11:59 PM</span>
            </div>
            <div class="box pay">
                <small>টাকা জমা হয়</small>
                <b>{{ $payLabel }}</b>
                <span>পরের শুক্র ও শনিবার</span>
            </div>
        </div>
    </div>

    {{-- ===== সারসংক্ষেপ ===== --}}
    <div class="kpi-grid">
        <div class="kpi">
            <div class="ico g"><i class="fa-solid fa-receipt"></i></div>
            <div class="v">{{ $current['orders_count'] }}</div>
            <div class="l">সম্পন্ন অর্ডার</div>
            <div class="delta flat">এই সপ্তাহ</div>
        </div>
        <div class="kpi">
            <div class="ico g"><i class="fa-solid fa-bag-shopping"></i></div>
            <div class="v">{{ $money($current['sales']) }}</div>
            <div class="l">মোট বিক্রি</div>
            <div class="delta flat">এই সপ্তাহ</div>
        </div>
        <div class="kpi">
            <div class="ico g"><i class="fa-solid fa-mobile-screen-button"></i></div>
            <div class="v">{{ $money($current['advance_total']) }}</div>
            <div class="l">অনলাইনে অগ্রিম</div>
            <div class="delta flat">প্ল্যাটফর্মের কাছে</div>
        </div>
        <div class="kpi">
            <div class="ico a"><i class="fa-solid fa-money-bill-wave"></i></div>
            <div class="v">{{ $money($current['cash_total']) }}</div>
            <div class="l">দোকানে নগদ</div>
            <div class="delta flat">আপনি নিজে নিয়েছেন</div>
        </div>
    </div>

    {{-- ===== হিসাব ===== --}}
    <div class="sec-head">
        <h6>এই সপ্তাহের হিসাব</h6>
        <span class="link" style="color:var(--ink-faint)">{{ $weekLabel }}</span>
    </div>
    <div class="rest-card">
        <div class="calc-row">
            <div class="k">মোট বিক্রি<small>সম্পন্ন অর্ডার, পুরো দাম</small></div>
            <div class="v">{{ $money($current['sales']) }}</div>
        </div>
        <div class="calc-row">
            <div class="k">দোকানে নগদ নিয়েছেন<small>পিকআপের সময় বাকি টাকা</small></div>
            <div class="v minus">− {{ $money($current['cash_total']) }}</div>
        </div>
        <div class="calc-row">
            <div class="k">অনলাইনে অগ্রিম<small>প্ল্যাটফর্ম আপনার জন্য রেখেছে</small></div>
            <div class="v">{{ $money($current['advance_total']) }}</div>
        </div>
        <div class="calc-row">
            <div class="k">প্ল্যাটফর্ম
                কমিশন<small>{{ rtrim(rtrim(number_format($current['commission_percent'], 2), '0'), '.') }}% সমন্বিত হার</small>
            </div>
            <div class="v minus">− {{ $money($current['commission_amount']) }}</div>
        </div>

        @if ($carriedIn > 0)
            <div class="calc-row">
                <div class="k">এই সপ্তাহের নেট</div>
                <div class="v">{{ $money($current['payable']) }}</div>
            </div>
            <div class="calc-row">
                <div class="k">আগের সপ্তাহ থেকে জমা<small>ন্যূনতম পেআউটের কম হওয়ায় জমা ছিল</small></div>
                <div class="v plus">+ {{ $money($carriedIn) }}</div>
            </div>
        @endif

        <div class="calc-row total">
            <div class="k">আপনি পাবেন</div>
            <div class="v">{{ $money($currentTotal) }}</div>
        </div>

        @if ($pending['count'] > 0)
            <div class="pay-hint">
                <i class="fa-regular fa-clock me-1"></i>{{ $pending['count'] }}টি অর্ডারের পিকআপ এখনও বাকি। নেওয়া হলে
                অগ্রিম {{ $money($pending['advance']) }} এই হিসাবে যোগ হবে।
            </div>
        @endif

        @if ($current['no_show_count'] > 0)
            <div class="pay-hint info">
                <i class="fa-solid fa-circle-info me-1"></i>{{ $current['no_show_count'] }}টি অর্ডারে কেউ নিতে আসেননি।
                সেগুলোর অগ্রিম ফেরত হয় না। খাবারের পূর্ণ দামের ওপর অর্ডারে নির্ধারিত কমিশন বাদে অবশিষ্ট অগ্রিম আপনার হিসাবে ধরা হয়েছে।
            </div>
        @endif
    </div>

    {{-- ===== গত ৭ দিন ===== --}}
    <div class="sec-head">
        <h6>গত 7 দিন</h6>
        <span class="link" style="color:var(--ink-faint)">দৈনিক বিক্রি</span>
    </div>
    <div class="rest-card">
        <div class="spark">
            @foreach ($days as $day)
                <div class="col {{ $day['today'] ? 'now' : '' }}" title="{{ $money($day['amount']) }}">
                    <div class="bar" style="height:{{ $day['height'] }}%"></div>
                    <div class="d">{{ $day['label'] }}</div>
                </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-between mt-3 pt-3" style="border-top:1px solid var(--border);font-size:.84rem">
            @if ($bestDay)
                <span style="color:var(--ink-faint)">সবচেয়ে ভালো দিন — {{ $bestDay['full'] }}</span>
                <b>{{ $money($bestDay['amount']) }}</b>
            @else
                <span style="color:var(--ink-faint)">গত 7 দিনে এখনও কোনো সম্পন্ন অর্ডার নেই</span>
            @endif
        </div>
    </div>

    {{-- ===== পেআউট ইতিহাস ===== --}}
    <div class="sec-head">
        <h6>পেআউট ইতিহাস</h6>
        <span class="link" style="color:var(--ink-faint)">প্রতি সপ্তাহের হিসাব</span>
    </div>
    <div class="rest-card">
        @forelse ($history as $row)
            <div class="rest-payout-row">
                <div class="pico {{ $row['paid'] ? '' : 'wait' }}">
                    <i
                        class="fa-solid {{ $row['paid'] ? 'fa-check' : ($row['carried'] ? 'fa-arrow-right' : 'fa-hourglass-half') }}"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $range($row['start'], $row['end']) }}</div>
                    <div class="small" style="color:var(--ink-faint)">
                        {{ $row['orders'] }}টি অর্ডার ·
                        @if ($row['paid'])
                            {{ $d($row['paidAt']) }}-এ জমা{{ $row['method'] ? ' · ' . $row['method'] : '' }}
                        @elseif ($row['settled'])
                            নিষ্পত্তি — প্রদেয় টাকা নেই
                        @elseif ($row['merged'])
                            পরের সপ্তাহের পেআউটে যোগ হয়েছে
                        @elseif ($row['carried'])
                            ন্যূনতমের কম, পরের সপ্তাহে যোগ হবে
                        @else
                            জমা হবে {{ $range($row['payFrom'], $row['payTo']) }}
                        @endif
                        @if ($row['carriedIn'] > 0)
                            <br>আগের জমা {{ $money($row['carriedIn']) }} সহ
                        @endif
                    </div>
                </div>
                <div class="text-end">
                    <div class="amt">{{ $money($row['amount']) }}</div>
                    <div class="status"
                        style="color:{{ $row['paid'] ? 'var(--primary-dark)' : ($row['carried'] ? 'var(--ink-faint)' : 'var(--amber-dark)') }}">
                        @if ($row['paid'])
                            জমা হয়েছে
                        @elseif ($row['settled'])
                            নিষ্পত্তি — প্রদেয় টাকা নেই
                        @elseif ($row['merged'])
                            যোগ হয়েছে
                        @elseif ($row['carried'])
                            পরের সপ্তাহে যোগ হবে
                        @else
                            প্রক্রিয়াধীন
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="pay-empty">
                <i class="fa-regular fa-clipboard d-block mb-2" style="font-size:1.6rem"></i>
                এখনও কোনো সপ্তাহের পেআউট হয়নি। প্রথম সম্পন্ন সপ্তাহের পর এখানে দেখা যাবে।
            </div>
        @endforelse
    </div>

<div class="sec-head"><h6>সব পেআউটের রেকর্ড</h6></div><div class="rest-card"><div class="table-responsive"><table class="table"><thead><tr><th>সপ্তাহ</th><th>মোট</th><th>অবস্থা</th><th>পরিশোধের রেফারেন্স</th></tr></thead><tbody>@forelse($allPayouts as $record)<tr><td>{{ $record->week_start->format('d M Y') }} — {{ $record->week_end->format('d M Y') }}</td><td>{{ $money($record->total_amount) }}</td><td>{{ $record->status === 'settled' ? 'নিষ্পত্তি — প্রদেয় টাকা নেই' : ($record->status === 'paid' ? 'পরিশোধিত' : ($record->status === 'carried' ? ($record->carried_to_payout_id ? 'পরের পেআউটে যুক্ত' : 'পরবর্তী সপ্তাহে বহন') : 'পরিশোধ বাকি')) }}</td><td>{{ $record->reference ?: '—' }} @if($record->paid_at)<small class="d-block">{{ $record->paid_at->format('d M Y') }}</small>@endif</td></tr>@empty<tr><td colspan="4">এখনও পেআউট তৈরি হয়নি।</td></tr>@endforelse</tbody></table></div>{{ $allPayouts->links() }}</div>
@endsection

{{-- পেআউট এখন সাপ্তাহিক অটো, তাই এই পেজে আলাদা FAB নেই --}}
@section('fab')
@endsection
