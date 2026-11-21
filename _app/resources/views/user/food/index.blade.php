@extends('user.layouts.app')

@section('title', $food->name . ' — KhabarChai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/food-details.css') }}">
    <style>
        @media (max-width: 991.98px) {
            body {
                padding-top: 60px;
            }
        }
    </style>
    <style>
        .ub-toast-wrap {
            position: fixed;
            left: 50%;
            bottom: 90px;
            transform: translateX(-50%);
            z-index: 2000;
            display: flex;
            flex-direction: column;
            gap: .5rem;
            align-items: center;
            pointer-events: none;
            width: max-content;
            max-width: calc(100vw - 2rem);
        }

        .ub-toast {
            pointer-events: auto;
            background: #1f2a24;
            color: #fff;
            padding: .6rem .9rem;
            border-radius: 10px;
            font-size: .88rem;
            box-shadow: 0 6px 20px rgba(0, 0, 0, .25);
        }

        .ub-toast.error {
            background: #b3261e;
        }

        .ub-toast a {
            color: #9be7b0;
            font-weight: 600;
            margin-left: .6rem;
        }

        /* mobile topbar cart button: icon + text pill */
        .mobile-page-topbar .topbar-cart {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            height: 36px;
            padding: 0 .85rem;
            border-radius: 999px;
            font-size: .85rem;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
            text-decoration: none;
        }

        .mobile-page-topbar .topbar-cart i {
            font-size: .85rem;
        }

        .mobile-page-topbar .topbar-cart .cart-badge {
            margin: 0;
        }

        /* dui button: stepper-er pashe, jayga na hole niche nambe */
        .sticky-buy-bar {
            flex-wrap: wrap;
            align-items: center;
        }

        .sticky-buy-bar .buy-actions {
            flex: 1 1 240px;
            display: flex;
            gap: .8rem;
        }

        .sticky-buy-bar .buy-actions button {
            flex: 1;
            font-size: .88rem;
            padding-left: .6rem;
            padding-right: .6rem;
            white-space: nowrap;
        }

        .sticky-buy-bar .buy-actions button:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .detail-shop-row {
            color: inherit;
            text-decoration: none;
            cursor: pointer;
        }



        /* ---- Chhoto screen: shob ek line-e, kom jayga nebe ---- */
        @media (max-width: 575.98px) {
            .sticky-buy-bar {
                flex-wrap: nowrap;
                gap: .8rem;
                /* padding: .55rem .75rem;
                                                                                                                                                                                                                                                                                                                                                                                            padding-bottom: calc(.55rem + env(safe-area-inset-bottom)); */
            }

            .sticky-buy-bar .qty-stepper button {
                width: 30px;
                height: 40px;
                font-size: 1rem;
            }

            .sticky-buy-bar .qty-value {
                min-width: 20px;
                font-size: .92rem;
            }

            .sticky-buy-bar .buy-actions {
                flex: 1 1 0;
                min-width: 0;
                gap: .8rem;
            }

            /* cart button: 385px ba tar bashi hole icon + text */
            .sticky-buy-bar #cart-btn {
                flex: 1 1 0;
                min-width: 0;
                height: 40px;
                padding: 0 .5rem;
                font-size: .8rem;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                white-space: nowrap;
            }

            .sticky-buy-bar #buy-now-btn {
                flex: 1 1 0;
                min-width: 0;
                height: 45px;
                padding: 0 .5rem;
                font-size: 1rem;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }

        /* ---- 385px er kom: cart button shudhu icon, gol ---- */
        @media (max-width: 374.98px) {
            .sticky-buy-bar #cart-btn {
                flex: 0 0 54px;
                width: 40px;
                height: 43px;
                padding: 0;
                font-size: 18px;
            }

            .sticky-buy-bar #cart-btn .cart-label {
                display: none;
            }
        }
    </style>
@endpush

@php
    use Carbon\Carbon;

    $r = $food->restaurant;
    $fallback = asset('assets/user/images/icon.svg');
    $photo = $food->image_src;
    $shopLogo = \App\Models\FoodListing::resolveResturantImageUrl($r->logo_url);

    // ---- price / discount ----
    $orig = (float) $food->original_price;
    $now = (float) $food->discounted_price;
    $pct = $food->discount_percent ?: ($orig > 0 && $now < $orig ? round((1 - $now / $orig) * 100) : 0);
    $money = fn($v) => '৳' . rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $saved = max($orig - $now, 0);

    // ---- distance ----
    $km = (float) $food->distance_km;
    $tm = max(1, (int) ceil((($km * 1.3) / 20) * 60));
    $timeText = $tm < 60 ? $tm . ' মিনিট' : intdiv($tm, 60) . ' ঘণ্টা' . ($tm % 60 ? ' ' . $tm % 60 . ' মিনিট' : '');
    $kmText = $km < 1 ? round($km * 1000) . ' মি' : number_format($km, 1) . ' কিমি';

    // ---- pickup window ----
    $date = Carbon::parse($food->pickup_date);
    $start = Carbon::parse($food->pickup_date->format('Y-m-d') . ' ' . $food->pickup_start_time);
    $end = Carbon::parse($food->pickup_date->format('Y-m-d') . ' ' . $food->pickup_end_time);

    $bnTime = function (Carbon $t) {
        $h = (int) $t->format('G');
        $period = match (true) {
            $h >= 4 && $h < 6 => 'ভোর',
            $h >= 6 && $h < 12 => 'সকাল',
            $h >= 12 && $h < 16 => 'দুপুর',
            $h >= 16 && $h < 17 => 'বিকাল',
            $h >= 17 && $h < 20 => 'সন্ধ্যা',
            default => 'রাত',
        };
        $h12 = $h % 12 ?: 12;
        $m = (int) $t->format('i');
        return $period . ' ' . $h12 . ($m ? ':' . $t->format('i') : 'টা');
    };
    $short = fn(Carbon $t) => $t->format('i') === '00' ? $t->format('g') : $t->format('g:i');
    $shortWindow = $short($start) . '–' . $short($end) . ' টা';
    $dayPrefix = $date->isToday() ? '' : ($date->isTomorrow() ? 'কাল ' : $date->format('d/m') . ' ');

    // ---- claims ----
    $total = max((int) $food->quantity, 1);
    $left = max((int) $food->remaining_quantity, 0);
    $claimed = max($total - $left, 0);
    $fill = min(100, round(($claimed / $total) * 100));

    // ---- item quantity + unit ----
    $qty = $food->item_quantity
        ? rtrim(rtrim(number_format((float) $food->item_quantity, 2, '.', ''), '0'), '.')
        : null;
    $qtyText = $qty ? trim($qty . ' ' . ($food->itemUnit->name ?? '')) : null;

    // ---- Rating (restaurants.rating / rating_count) + advance % (site_settings) ----
    $rating = $r->rating_count > 0 ? number_format((float) $r->rating, 1) : null;
    $advancePercent = \App\Models\SiteSetting::advancePercent();
@endphp

@section('content')
    <div class="mobile-page-topbar">
        <a href="{{ route('user.home') }}" class="icon-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>খাবারের বিস্তারিত</h1>
        <a href="{{ route('user.cart') }}" class="btn-brand-outline topbar-cart ms-auto">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>কার্ট</span>
            <span class="cart-badge {{ $cartCount ?? 0 ? '' : 'd-none' }}" data-cart-count>{{ $cartCount ?? 0 }}</span>
        </a>
    </div>

    <div class="container-app mx-auto px-lg-4 pt-lg-4">
        <div class="detail-split {{ $moreFoods->isNotEmpty() ? 'has-more' : '' }}">

            <div class="gallery-col">
                <div class="detail-gallery">
                    <img src="{{ $photo }}" alt="{{ $food->name }}">
                    <div class="gallery-fade"></div>
                    <div class="gallery-top-actions">
                        {{-- Desktop-e back button (mobile-e topbar-er back ache) --}}
                        <a href="{{ route('user.home') }}" class="icon-btn d-none d-lg-inline-flex" aria-label="ফিরে যান"><i
                                class="fa-solid fa-arrow-left"></i></a>
                        <span class="d-lg-none"></span>
                        @if ($pct > 0)
                            <span class="badge-discount">{{ $pct }}% ছাড়</span>
                        @else
                            <span></span>
                        @endif

                    </div>
                </div>
            </div>

            <div class="info-col">
                <div class="detail-body">

                    @if (session('status'))
                        <div class="mb-2"
                            style="padding:.6rem .8rem;border-radius:10px;background:#e8f5e9;font-size:.88rem;">
                            <i class="fa-solid fa-circle-check"></i> {{ session('status') }}
                            <a href="{{ route('user.cart') }}"><strong>কার্ট দেখুন</strong></a>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="mb-2"
                            style="padding:.6rem .8rem;border-radius:10px;background:#fdecea;font-size:.88rem;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <a href="{{ route('user.shop.show', $r->user_name) }}" class="detail-shop-row">
                        <img src="{{ $shopLogo }}" alt="{{ $r->name }}">
                        <div>
                            <div class="shop-name">{{ $r->name }}</div>
                            <div class="shop-sub">
                                @if ($rating)
                                    <span class="rating-pill"><i class="fa-solid fa-star"></i> {{ $rating }}</span>
                                    <span>({{ $r->rating_count }})</span>
                                @else
                                    <span>নতুন</span>
                                @endif
                                @if ($area)
                                    · {{ $area }}
                                @endif
                            </div>
                        </div>
                        <span class="btn-sm-brand-outline">দোকান দেখুন</span>
                    </a>

                    <div class="detail-title-row">
                        <h1>{{ $food->name }}</h1>
                    </div>

                    @if ($food->foodCategory || $qtyText)
                        <div class="text-muted-brand mb-1" style="font-size:.9rem;">
                            @if ($food->foodCategory)
                                <span><i class="fa-solid fa-utensils"></i> {{ $food->foodCategory->name }}</span>
                            @endif
                            @if ($qtyText)
                                <span class="ms-2"><i class="fa-solid fa-bag-shopping"></i> {{ $qtyText }}</span>
                            @endif
                        </div>
                    @endif

                    @if ($food->description)
                        <p class="text-muted-brand mb-2" style="font-size:.9rem;">{{ $food->description }}</p>
                    @endif

                    <div class="detail-price-row">
                        <span class="price-now">{{ $money($now) }}</span>
                        @if ($orig > $now)
                            <span class="price-old">{{ $money($orig) }}</span>
                            <span class="save-tag">{{ $money($saved) }} সাশ্রয়</span>
                        @endif
                    </div>

                    <div class="stat-tiles">
                        <div class="stat-tile">
                            <i class="fa-solid fa-location-dot"></i>
                            <strong>{{ $kmText }}</strong>
                            <span> {{ $timeText }}</span>
                        </div>
                        <div class="stat-tile">
                            <i class="fa-regular fa-clock"></i>
                            <strong>{{ $shortWindow }}</strong>
                            <span>{{ $dayPrefix }}সংগ্রহের সময়</span>
                        </div>
                        <div class="stat-tile">
                            <i class="fa-solid fa-box-open"></i>
                            <strong>{{ $left }}টি বাকি</strong>
                            <span>{{ $claimed }}টি বুক হয়েছে</span>
                        </div>
                    </div>

                    <div class="claim-progress mb-4">
                        <div class="track">
                            <div class="fill" style="width:{{ $fill }}%"></div>
                        </div>
                        <div class="claim-labels">
                            <span><strong>{{ $claimed }}টি</strong> ইতিমধ্যে বুক হয়েছে</span>
                            <span>মোট {{ $total }}টি</span>
                        </div>
                    </div>

                    <div class="section-block">
                        <h2>সংগ্রহের ঠিকানা</h2>
                        <p>{{ $food->pickup_address ?: $r->address ?: '—' }}</p>
                    </div>

                    <div class="section-block">
                        <h2>সংগ্রহের নিয়ম</h2>
                        <ul class="pickup-steps">
                            <li>
                                <span class="step-icon"><i class="fa-solid fa-check"></i></span>
                                <div><strong>অর্ডার নিশ্চিত করুন</strong><span>মোট মূল্যের {{ $advancePercent }}% অগ্রিম
                                        পরিশোধ করুন</span>
                                </div>
                            </li>
                            <li>
                                <span class="step-icon"><i class="fa-solid fa-qrcode"></i></span>
                                <div><strong>পিকআপ কোড সংরক্ষণ করুন</strong><span>দোকানে দেখানোর জন্য কোডটি রাখুন</span>
                                </div>
                            </li>
                            <li>
                                <span class="step-icon"><i class="fa-solid fa-shop"></i></span>
                                <div><strong>সময়মতো সংগ্রহ করুন</strong><span>{{ $dayPrefix }}{{ $bnTime($start) }} –
                                        {{ $bnTime($end) }}-র মধ্যে দোকানে গিয়ে বাকি {{ 100 - $advancePercent }}%
                                        পরিশোধ করুন</span></div>
                            </li>
                        </ul>
                    </div>

                    <div class="sticky-buy-bar">
                        @if ($isAvailable)
                            <div class="qty-stepper">
                                <button type="button" aria-label="কমান">−</button>
                                <span class="qty-value">1</span>
                                <button type="button" aria-label="বাড়ান">+</button>
                            </div>
                            <form id="cart-form" method="POST" action="{{ route('user.cart.store') }}" class="d-none">
                                @csrf
                                <input type="hidden" name="food_listing_id" value="{{ $food->id }}">
                                <input type="hidden" name="quantity" id="cart-qty" value="1">
                            </form>

                            {{-- Buy now: kartе jog na kore chosen quantity niye sorasori checkout-e jabe --}}
                            <form id="buy-now-form" method="POST" action="{{ route('user.cart.buy-now') }}"
                                class="d-none">
                                @csrf
                                <input type="hidden" name="food_listing_id" value="{{ $food->id }}">
                                <input type="hidden" name="quantity" id="buy-now-qty" value="1">
                            </form>

                            <div class="buy-actions">
                                <button type="submit" form="cart-form" id="cart-btn" class="btn-big-brand-outline"
                                    aria-label="কার্টে যোগ করুন">
                                    <i class="fa-solid fa-cart-shopping"></i>
                                    <span class="cart-label ms-1">কার্টে যোগ</span>
                                </button>
                                <button type="submit" form="buy-now-form" id="buy-now-btn" class="btn-big-brand">
                                    অর্ডার — {{ $money($now) }}
                                </button>
                            </div>
                        @else
                            <span class="btn-brand" style="opacity:.6;pointer-events:none;width:100%;text-align:center;">
                                {{ $left <= 0 ? 'স্টক শেষ' : 'সংগ্রহের সময় শেষ' }}
                            </span>
                        @endif
                    </div>

                </div>
            </div>

        </div>

        {{-- Aro khabar: user-er 10 km-er moddhe, random 12ta, pagination nai --}}
        @if ($moreFoods->isNotEmpty())
            <section class="more-foods">
                <div class="more-foods-head">
                    <h2>আরও খাবার</h2>
                    <span>আপনার ১০ কিমির মধ্যে</span>
                </div>
                <div class="food-grid">
                    @foreach ($moreFoods as $f)
                        @include('user.home.partials.food-card', ['f' => $f])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const unitPrice = {{ $now }};
            const maxQty = Math.min(99, {{ $left }});
            const $qty = $('.qty-value');
            const $cartBtn = $('#cart-btn');
            const $nowBtn = $('#buy-now-btn');

            function toast(msg, isError, link) {
                let $wrap = $('.ub-toast-wrap');
                if (!$wrap.length) $wrap = $('<div class="ub-toast-wrap"></div>').appendTo('body');
                const $t = $('<div class="ub-toast"></div>').toggleClass('error', !!isError).text(msg).appendTo(
                    $wrap);
                if (link) $('<a></a>').attr('href', link.href).text(link.text).appendTo($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 3500);
            }

            $('.qty-stepper button').on('click', function() {
                let val = parseInt($qty.text());
                val = $(this).text().trim() === '+' ? Math.min(maxQty, val + 1) : Math.max(1, val - 1);
                $qty.text(val);
                $('#cart-qty').val(val);
                $('#buy-now-qty').val(val);
                $nowBtn.text('অর্ডার — ৳' + (val * unitPrice).toFixed(2).replace(/\.?0+$/, ''));
            });

            // ---------- Buy now (normal submit -> checkout page) ----------
            // Double-click-e dui-bar request jabe na
            $('#buy-now-form').on('submit', function() {
                $nowBtn.prop('disabled', true);
                $cartBtn.prop('disabled', true);
            });

            // Checkout theke Back chaple (bfcache) button-gulo abar chalu hobe
            $(window).on('pageshow', function(e) {
                if (e.originalEvent && e.originalEvent.persisted) {
                    $nowBtn.prop('disabled', false);
                    $cartBtn.prop('disabled', false);
                }
            });

            // ---------- Add to cart (AJAX, page reload chhara) ----------
            $('#cart-form').on('submit', function(e) {
                e.preventDefault();
                if ($cartBtn.prop('disabled')) return;

                // shudhu icon ta spinner hobe, text jayga moto thakbe
                const $icon = $cartBtn.find('i');
                const oldIconClass = $icon.attr('class');
                $cartBtn.prop('disabled', true);
                $icon.attr('class', 'fa-solid fa-spinner fa-spin');
                $nowBtn.prop('disabled', true);

                $.ajax({
                        url: this.action,
                        method: 'POST',
                        dataType: 'json',
                        data: $(this).serialize()
                    })
                    .done(function(d) {
                        toast(d.message, false, {
                            href: '{{ route('user.cart') }}',
                            text: 'কার্ট দেখুন'
                        });
                        // layout-er setCartCount: number update + 0 theke beshi hole d-none shoriye dey
                        window.setCartCount(d.count);
                    })
                    .fail(function(xhr) {
                        if (xhr.status === 419 || xhr.status === 401) {
                            toast('সেশন শেষ হয়ে গেছে, পেজ রিলোড হচ্ছে…', true);
                            return setTimeout(() => location.reload(), 1200);
                        }
                        const j = xhr.responseJSON || {};
                        const msg = j.errors ? Object.values(j.errors)[0][0] : (j.message ||
                            'কিছু একটা সমস্যা হয়েছে, আবার চেষ্টা করুন।');
                        toast(msg, true);
                    })
                    .always(() => {
                        $icon.attr('class', oldIconClass);
                        $cartBtn.prop('disabled', false);
                        $nowBtn.prop('disabled', false);
                    });
            });
        });
    </script>
@endpush
