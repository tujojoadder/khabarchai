@extends('restaurant.layouts.app')

@section('title', 'ড্যাশবোর্ড ')

@php
    $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

    $ordersTotalCount = $ordersTotal ?? count($todaysOrders);
    $activeCount = count($activeListings);
    $weekTotal = collect($weekChart)->sum('amount');
    $todayAmount = collect($weekChart)->last()['amount'] ?? 0;
@endphp

@push('styles')
    <style>
        /* ===== স্বাগতম ===== */
        .dash-hello {
            margin: 14px 0 4px;
        }

        .dash-hello .t {
            font-family: 'Anek Bangla', 'Hind Siliguri', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--ink);
        }

        .dash-hello .s {
            font-size: .84rem;
            color: var(--ink-soft);
            margin-top: 2px;
        }

        .dash-hello .s b {
            color: var(--primary-dark);
        }

        /* ===== KPI: ছোট স্ক্রিনে ২ কলাম, বড়তে ৪ ===== */
        .dash-kpis.kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            margin-top: 12px;
        }

        @media (min-width: 768px) {
            .dash-kpis.kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        /* ===== লেআউট: ছোট স্ক্রিনে অর্ডার → লিস্টিং → আয়, বড় স্ক্রিনে দুই কলাম ===== */
        .dash-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            grid-template-areas:
                "orders"
                "listings"
                "chart";
            column-gap: 16px;
            margin-top: 4px;
        }

        .dash-orders {
            grid-area: orders;
            min-width: 0;
        }

        .dash-listings {
            grid-area: listings;
            min-width: 0;
        }

        .dash-chart {
            grid-area: chart;
            min-width: 0;
        }

        @media (min-width: 992px) {
            .dash-grid {
                grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
                grid-template-rows: auto 1fr;
                grid-template-areas:
                    "orders listings"
                    "chart listings";
                align-items: start;
            }
        }

        /* ===== অর্ডার সারি ===== */
        .dash-orders .rest-listing-mini,
        .dash-listings .rest-listing-mini {
            border-radius: var(--radius-sm);
            transition: background .15s ease;
        }

        .dash-orders .rest-listing-mini:hover,
        .dash-listings .rest-listing-mini:hover {
            background: var(--surface-2);
        }

        .dash-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 22px;
            padding: 0 7px;
            margin-left: 6px;
            border-radius: 999px;
            background: var(--amber-tint);
            color: var(--amber-dark);
            font-size: .72rem;
            font-weight: 700;
            vertical-align: middle;
        }

        /* ===== খালি অবস্থা ===== */
        .dash-empty {
            text-align: center;
            padding: 28px 12px;
            color: var(--ink-faint);
            font-size: .86rem;
        }

        .dash-empty i {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            margin: 0 auto 10px;
            border-radius: 50%;
            background: var(--primary-tint);
            color: var(--primary-dark);
            font-size: 1.3rem;
        }

        /* ===== আয়ের চার্টের সারাংশ ===== */
        .dash-chart-sum {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed var(--border);
            font-size: .84rem;
            color: var(--ink-faint);
        }

        .dash-chart-sum b {
            color: var(--primary-dark);
            font-size: 1rem;
        }

        /* ছোট স্ক্রিনে ইনস্টল বার ও শর্টকাট একটু গোছানো */
        @media (max-width: 575.98px) {
            .rest-quick-actions {
                gap: 8px;
            }
        }
    </style>
@endpush

@section('topbar')
    <div>
        <h5>ড্যাশবোর্ড</h5>
    </div>

    <div class="d-flex align-items-center gap-3">
        {{-- <button type="button" class="btn btn-rest-primary px-3"
            onclick="window.location.href='{{ route('restaurant.order.index') }}'">
            <i class="fa-solid fa-qrcode me-1"></i>
            পিকআপ যাচাই
        </button> --}}

        
        <a href="{{ route('restaurant.profile.index') }}"><img class="avatar-chip"
                src="{{ \App\Models\FoodListing::resolveResturantImageUrl($shop->logo_url) }}" alt="দোকানের ছবি"></a>
    </div>
@endsection
@section('mobile_brand')
    <div class="brand">ড্যাশবোর্ড <small></small></div>
@endsection


@section('content')

    <div class="rest-quick-actions mt-3">
        <a href="{{ route('restaurant.order.index') }}" class="qa-btn"><i class="fa-solid fa-qrcode"></i>পিকআপ যাচাই</a>
        <a href="{{ route('restaurant.food-listings.create') }}" class="qa-btn"><i class="fa-solid fa-plus"></i>নতুন
            লিস্টিং</a>
        <a href="{{ route('restaurant.payout.index') }}" class="qa-btn"><i class="fa-solid fa-building-columns"></i>আয়
            দেখুন</a>
    </div>

    {{-- ===== এক নজরে ===== --}}
    <div class="kpi-grid dash-kpis">
        <div class="kpi">
            <div class="ico g"><i class="fa-solid fa-receipt"></i></div>
            <div class="v">{{ $ordersTotalCount }}</div>
            <div class="l">আজকের অর্ডার</div>
            <div class="delta d-blue">পিকআপ আজ</div>
        </div>
        <div class="kpi">
            <div class="ico a"><i class="fa-regular fa-clock"></i></div>
            <div class="v">{{ $ordersPending }}</div>
            <div class="l">পিকআপ বাকি</div>
            <div class="delta d-amber">এখনও নেয়নি</div>
        </div>
        <div class="kpi">
            <div class="ico g"><i class="fa-solid fa-box-open"></i></div>
            <div class="v">{{ $activeCount }}</div>
            <div class="l">চালু লিস্টিং</div>
            <div class="delta d-green">এখন বিক্রি হচ্ছে</div>
        </div>
        <div class="kpi">
            <div class="ico g"><i class="fa-solid fa-bangladeshi-taka-sign"></i></div>
            <div class="v">{{ $money($todayAmount) }}</div>
            <div class="l">আজকের আয়</div>
            <div class="delta d-purple">৭ দিনে {{ $money($weekTotal) }}</div>
        </div>
    </div>

    {{-- ছোট স্ক্রিনে ক্রম: আজকের অর্ডার → চালু লিস্টিং → গত ৭ দিনের আয় --}}
    <div class="dash-grid mt-3">

        {{-- ===== আজকের অর্ডার ===== --}}
        <div class="dash-orders">
            <div class="sec-head mx-3">
                <h6>আজকের অর্ডার
                    @if ($ordersPending > 0)
                        <span class="dash-count">{{ $ordersPending }}টি বাকি</span>
                    @endif
                </h6>
                <a class="link" href="{{ route('restaurant.order.index') }}">সব অর্ডার</a>
            </div>
            <div class="rest-card">
                @forelse ($todaysOrders as $order)
                    <a class="rest-listing-mini" href="{{ route('restaurant.order.index') }}">
                        <img src="{{ $order['photo'] }}" alt="">
                        <div class="flex-grow-1">
                            <div class="name">{{ $order['customer'] }}</div>
                            <div class="meta">#{{ $order['code'] }} · {{ $order['summary'] }} · {{ $order['time'] }}
                            </div>
                        </div>
                        <span class="badge {{ $order['class'] }}">{{ $order['label'] }}</span>
                    </a>
                @empty
                    <div class="dash-empty">
                        <i class="fa-regular fa-clipboard"></i>
                        আজ এখনও কোনো অর্ডার নেই।
                    </div>
                @endforelse

                @if ($ordersTotalCount > count($todaysOrders))
                    <div class="text-center pt-2">
                        <a class="link" href="{{ route('restaurant.order.index') }}">
                            আরও {{ $ordersTotalCount - count($todaysOrders) }}টি অর্ডার দেখুন
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- ===== চালু লিস্টিং ===== --}}
        <div class="dash-listings">
            <div class="sec-head mx-3">
                <h6>চালু লিস্টিং</h6>
                <a class="link" href="{{ route('restaurant.food-listing.index') }}">সব লিস্টিং</a>
            </div>
            <div class="rest-card">
                @forelse ($activeListings as $l)
                    <a class="rest-listing-mini" href="{{ route('restaurant.food-listing.index') }}">
                        <img src="{{ $l['photo'] }}" alt="">
                        <div class="flex-grow-1">
                            <div class="name">{{ $l['name'] }}</div>
                            <div class="meta">{{ $l['left'] }} টি বাকি · ৳{{ $l['old'] }} → ৳{{ $l['new'] }}
                            </div>
                            <div class="stock mt-2">
                                <div class="track"><i
                                        style="width:{{ $l['pct'] }}%;background:{{ $l['color'] }}"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="dash-empty">
                        <i class="fa-regular fa-folder-open"></i>
                        এখন কোনো চালু লিস্টিং নেই।
                        <div class="mt-2">
                            <a href="{{ route('restaurant.food-listings.create') }}"
                                class="btn btn-sm btn-rest-primary">নতুন লিস্টিং</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ===== গত ৭ দিনের আয় ===== --}}
        <div class="dash-chart">
            <div class="sec-head mx-3">
                <h6>গত 7 দিনের আয়</h6>
                <a class="link" href="{{ route('restaurant.payout.index') }}">বিস্তারিত</a>
            </div>
            <div class="rest-card">
                <div class="spark">
                    @foreach ($weekChart as $day)
                        <div class="col {{ $day['today'] ? 'now' : '' }}" title="{{ $money($day['amount']) }}">
                            <div class="bar" style="height:{{ $day['pct'] }}%"></div>
                            <div class="d">{{ $day['label'] }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="dash-chart-sum">
                    <span>৭ দিনে মোট</span>
                    <b>{{ $money($weekTotal) }}</b>
                </div>
            </div>
        </div>

    </div>

@endsection
