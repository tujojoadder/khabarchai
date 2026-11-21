@extends('user.layouts.app')

@section('title', 'হোম — KhabarChai')

@push('styles')
    <style>
        /* filter/search cholar somoy purono card gulo "disabled" dekhabe */
        .is-filtering {
            opacity: .45;
            pointer-events: none;
            cursor: not-allowed;
            transition: opacity .15s ease;
        }

        /* ---- Nicer empty state (khabar / dokan na thakle) ---- */
        .no-result {
            grid-column: 1 / -1;
            flex: 0 0 100%;
            min-width: 100%;
            text-align: center;
            padding: 2.2rem 1.25rem;
            margin: .5rem 0;
            background: var(--color-surface, #fff);
            border: 1.5px dashed var(--color-border-strong, #e3d9d0);
            border-radius: var(--radius-lg, 18px);
        }

        .no-result-icon {
            width: 76px;
            height: 76px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            color: var(--color-primary, #A6362C);
            background: var(--color-primary-tint, #fbeceb);
            box-shadow: 0 0 0 8px rgba(166, 54, 44, .06);
        }

        .no-result h5 {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0 0 .35rem;
            color: var(--color-text, #2b2b2b);
        }

        .no-result p {
            font-size: .85rem;
            color: var(--color-text-muted, #777);
            margin: 0 auto;
            max-width: 290px;
            line-height: 1.55;
        }

        .no-result-btn {
            margin-top: 1rem;
            border: 0;
            background: var(--color-primary, #A6362C);
            color: #fff;
            font-weight: 700;
            font-size: .85rem;
            padding: .6rem 1.3rem;
            border-radius: 999px;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('assets/user/css/home.css') }}?v=20261031-sm-md-spacing">
    <style>
        @media (max-width: 991px) {
            body {
                padding-top: 2vh;
                padding-bottom: calc(var(--bottom-nav-h) + 10px);
            }
        }
    </style>
    <style>
        /* ================= Location pill + dropdown ================= */
        .loc-dropdown-wrap {
            position: relative;
        }

        .location-pill span {
            max-width: min(220px, 50vw);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .location-pill .loc-caret {
            font-size: .68rem;
            margin-left: .45rem;
            transition: transform .2s ease;
        }

        .loc-dropdown-wrap:has(.loc-menu:not(.d-none)) .loc-caret {
            transform: rotate(180deg);
        }

        .loc-menu {
            position: absolute;
            top: calc(100% + 12px);
            left: 0;
            z-index: 60;
            width: min(360px, 90vw);
            background: #fff;
            border: 1px solid var(--color-border, #eee);
            border-radius: 18px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, .16), 0 2px 8px rgba(0, 0, 0, .06);
            padding: .5rem;
            animation: locMenuIn .16s ease;
        }

        /* uporer choto tir */
        .loc-menu::before {
            content: "";
            position: absolute;
            top: -7px;
            left: 28px;
            width: 14px;
            height: 14px;
            background: #fff;
            border-left: 1px solid var(--color-border, #eee);
            border-top: 1px solid var(--color-border, #eee);
            transform: rotate(45deg);
        }

        .loc-menu.d-none {
            display: none !important;
        }

        @keyframes locMenuIn {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loc-menu-head {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .5rem .7rem .45rem;
            font-size: .74rem;
            font-weight: 700;
            letter-spacing: .02em;
            color: var(--color-text-muted, #777);
        }

        .loc-menu-head .loc-count {
            background: var(--color-primary-tint, #fbeceb);
            color: var(--color-primary, #A6362C);
            border-radius: 999px;
            padding: .1rem .55rem;
        }

        .loc-list {
            max-height: 46vh;
            overflow-y: auto;
            scrollbar-width: thin;
            padding-right: 2px;
        }

        .loc-item {
            display: flex;
            align-items: center;
            gap: .4rem;
            margin-bottom: .3rem;
            border: 1.5px solid transparent;
            border-radius: 14px;
            transition: background .15s ease, border-color .15s ease;
        }

        .loc-item:hover {
            background: #faf6f3;
        }

        .loc-item.is-active {
            background: var(--color-primary-tint, #fbeceb);
            border-color: rgba(166, 54, 44, .25);
        }

        .loc-item-main {
            flex: 1;
            display: flex;
            align-items: center;
            gap: .75rem;
            border: 0;
            background: transparent;
            text-align: left;
            padding: .6rem .7rem;
            min-width: 0;
        }

        .loc-item-main>i {
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: .95rem;
            color: var(--color-primary, #A6362C);
            background: var(--color-primary-tint, #fbeceb);
        }

        .loc-item.is-active .loc-item-main>i {
            background: var(--color-primary, #A6362C);
            color: #fff;
        }

        .loc-item-text {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .loc-item-text strong {
            font-size: .92rem;
            color: var(--color-text, #222);
        }

        .loc-item-text small {
            font-size: .76rem;
            color: var(--color-text-muted, #777);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .loc-selected {
            color: var(--color-success, #3d6b4f);
            font-size: 1.2rem;
            padding: 0 .85rem;
        }

        .loc-item form {
            margin: 0;
            padding: 0 .85rem;
        }

        .loc-radio {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 2px solid #c9ced6;
            background: #fff;
            padding: 0;
            cursor: pointer;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .loc-radio:hover {
            border-color: var(--color-primary, #A6362C);
            box-shadow: 0 0 0 4px rgba(166, 54, 44, .12);
        }

        .loc-add-btn {
            width: 100%;
            margin-top: .35rem;
            border: 1.5px dashed var(--color-primary, #A6362C);
            background: var(--color-primary-tint, #fbeceb);
            color: var(--color-primary, #A6362C);
            font-weight: 700;
            font-size: .88rem;
            padding: .75rem;
            border-radius: 14px;
            transition: background .15s ease, color .15s ease;
        }

        .loc-add-btn:hover {
            background: var(--color-primary, #A6362C);
            color: #fff;
        }

        /* ---- Boro screen: search box baye, location pill dane, ek row-e ---- */
        @media (min-width: 992px) {
            .home-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1.25rem;
            }

            .home-header .search-bar {
                order: 1;
                flex: 1 1 auto;
                max-width: 520px;
                margin: 0;
            }

            .home-header .header-top-row {
                order: 2;
                flex: 0 0 auto;
                margin: 0;
            }

            /* pill dane thake, tai dropdown daner dik theke bam-e khulbe */
            .loc-menu {
                left: auto;
                right: 0;
            }

            .loc-menu::before {
                left: auto;
                right: 28px;
            }
        }
    </style>
    <style>
        /* ---- Home loader (ekta-i loader: shop + food duita-r jonno) ---- */
        .listing-loader {
            display: none;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 0;
            font-size: 1.6rem;
            color: var(--color-primary, #A6362C);
        }

        /* fa-spin kokhono kokhono "reduce motion" ba CSS conflict-er karone kaj kore na,
                                                                                   tai nijer keyframe diye jor kore spin korano hoyeche */
        .listing-loader i {
            animation: listingSpin 1.6s linear infinite !important;
        }

        @keyframes listingSpin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        /* loading cholar somoy shudhu spinner; heading, card, pager sob lukiye thakbe */
        .load-wrap.is-loading .listing-loader {
            display: flex;
        }

        .load-wrap.is-loading>.load-target {
            display: none !important;
        }
    </style>
    <style>
        /* ---- Search clear (✕) button ---- */
        .search-bar {
            position: relative;
        }

        .search-bar input {
            padding-right: 2.6rem;
        }

        .search-clear {
            position: absolute;
            right: .8rem;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: var(--color-text-muted, #777);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .search-clear:hover {
            color: var(--color-primary, #A6362C);
            background: var(--color-primary-tint, #fbeceb);
        }
    </style>
    <style>
        /* ---- Filter bar (distance + sort) ---- */
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
            padding: .7rem 0.8rem 0;
        }

        @media (max-width: 991.98px) {
            .filter-bar {
                padding: .7rem 0rem 0;
            }
        }

        @media (min-width: 992px) {
            .filter-bar {
                padding-left: 0;
                padding-right: 0;
            }
        }

        .filter-select {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: #fff;
            border: 1.5px solid var(--color-border, #e5e7eb);
            border-radius: 999px;
            padding: .3rem .5rem .3rem .85rem;
            font-size: .82rem;
            font-weight: 600;
            color: var(--color-text, #222);
        }

        .filter-select:focus-within {
            border-color: var(--color-primary, #A6362C);
        }

        .filter-select>i {
            color: var(--color-primary, #A6362C);
            font-size: .8rem;
        }

        .filter-select select {
            border: 0;
            background: transparent;
            font: inherit;
            color: inherit;
            padding: .2rem .2rem .2rem 0;
            outline: none;
            cursor: pointer;
        }

        /* "ফিল্টার মুছুন" button — filter bar-er bhetor */
        .filter-clear {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            border: 0;
            background: var(--color-primary, #A6362C);
            color: #fff;
            font-size: .82rem;
            font-weight: 700;
            line-height: 1;
            padding: .4rem .95rem .4rem .4rem;
            border-radius: 999px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(166, 54, 44, .28);
            animation: fcPop .18s ease;
            transition: box-shadow .15s ease, transform .1s ease, filter .15s ease;
        }

        .filter-clear .fc-ic {
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, .22);
            font-size: .7rem;
        }

        .filter-clear .fc-ic i {
            transition: transform .35s ease;
        }

        .filter-clear:hover {
            filter: brightness(1.08);
            box-shadow: 0 6px 16px rgba(166, 54, 44, .35);
        }

        .filter-clear:hover .fc-ic i {
            transform: rotate(-360deg);
        }

        .filter-clear:active {
            transform: scale(.95);
        }

        @keyframes fcPop {
            from {
                opacity: 0;
                transform: scale(.85);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* ---- Choto device: shudhu reset button icon-only (select duto ager moto) ---- */
        @media (max-width: 575.98px) {
            .filter-clear {
                flex: 0 0 auto;
                width: 40px;
                height: 40px;
                padding: 0;
                gap: 0;
                justify-content: center;
            }

            .filter-clear .fc-text {
                display: none;
            }

            .filter-clear .fc-ic {
                width: 100%;
                height: 100%;
                background: transparent;
                font-size: .95rem;
            }
        }

        .count-chip {
            display: inline-block;
            margin-left: .35rem;
            padding: .2rem .70rem;
            border-radius: 999px;
            background: var(--color-primary-tint, #fbeceb);
            color: var(--color-primary, #A6362C);
            font-size: 1rem;
            font-weight: 700;
            vertical-align: middle;
        }

        /* ---- Shops: "সব দোকান দেখুন" click korle list-ta grid hoye jay ---- */
        #shopList.is-expanded {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: .75rem;
            overflow: visible;
        }

        #shopList.is-expanded .shop-card-pro {
            width: auto;
            min-width: 0;
            flex: none;
        }

        @media (min-width: 576px) {
            #shopList.is-expanded {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (min-width: 992px) {
            #shopList.is-expanded {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        /* ---- Load more / collapse ---- */
        .more-row {
            text-align: center;
            padding: .25rem 0 1.5rem;
        }

        .load-more-btn {
            border: 1.5px solid var(--color-primary, #A6362C);
            background: transparent;
            color: var(--color-primary, #A6362C);
            font-weight: 700;
            font-size: .9rem;
            padding: .65rem 1.6rem;
            border-radius: 999px;
            transition: background .15s ease, color .15s ease;
        }

        .load-more-btn:hover {
            background: var(--color-primary, #A6362C);
            color: #fff;
        }

        .no-result-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: .5rem;
            margin-top: 1rem;
        }

        .no-result-actions .no-result-btn {
            margin-top: 0;
        }

        .no-result-btn.alt {
            background: transparent;
            color: var(--color-primary, #A6362C);
            border: 1.5px solid var(--color-primary, #A6362C);
        }
    </style>
@endpush

@section('content')
    @php
        $bnDigits = fn($n) => (string) $n; // English digits
    @endphp
    <div class="container-app home-catalog mx-auto">

        <header class="home-header">
            <div class="header-top-row">
                {{-- Pill click korle saved location-er dropdown --}}
                <div class="loc-dropdown-wrap">
                    <button type="button" class="location-pill" id="openLocationPicker">
                        <i class="fa-solid fa-location-dot"></i>
                        <span>{{ $defaultLocation->label ?? 'লোকেশন সিলেক্ট করুন' }}</span>
                        <i class="fa-solid fa-chevron-down loc-caret"></i>
                    </button>

                    <div class="loc-menu d-none" id="locMenu">
                        <div class="loc-menu-head">
                            <span>সেভ করা লোকেশন</span>
                            <span class="loc-count">{{ $bnDigits(count($userLocations)) }}</span>
                        </div>
                        <div class="loc-list">
                            @foreach ($userLocations as $loc)
                                <div class="loc-item {{ $loc->is_default ? 'is-active' : '' }}">
                                    {{-- Row click -> Google Map (edit / update) --}}
                                    <button type="button" class="loc-item-main js-edit-location"
                                        data-id="{{ $loc->id }}" data-label="{{ $loc->label }}"
                                        data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <span class="loc-item-text">
                                            <strong>{{ $loc->label }}</strong>
                                            <small>{{ $loc->address }}</small>
                                        </span>
                                    </button>

                                    {{-- Selected badge ba ekdhakkay select korar button --}}
                                    @if ($loc->is_default)
                                        <span class="loc-selected" title="সিলেক্টেড"><i
                                                class="fa-solid fa-circle-check"></i></span>
                                    @else
                                        <form method="POST" action="{{ route('user.locations.default', $loc->id) }}">
                                            @csrf
                                            <button type="submit" class="loc-radio"
                                                title="এই লোকেশন সিলেক্ট করুন"></button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <button type="button" class="loc-add-btn" id="addLocationBtn">
                            <i class="fa-solid fa-plus"></i> নতুন লোকেশন যোগ করুন
                        </button>
                    </div>
                </div>
                <div class="header-actions d-lg-none">
                    <a href="{{ route('user.cart') }}" class="icon-btn d-lg-none icon-btn-cart">
                        <i class="fa-solid fa-cart-shopping"></i>
                        @php
                            $cartCountValue = $cartCount ?? 0;
                        @endphp

                        <span class="cart-count {{ $cartCountValue > 0 ? '' : 'd-none' }}" data-cart-count>
                            {{ $cartCountValue > 9 ? '9+' : $cartCountValue }}
                        </span>
                    </a>
                    
                </div>
            </div>

            <div class="search-bar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="খাবার বা দোকান খুঁজুন" autocomplete="off">
                <button type="button" id="searchClear" class="search-clear d-none" aria-label="মুছে ফেলুন">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </header>

        <div class="chip-scroll mt-2 mt-md-3" id="category-chips">
            <a href="#" class="chip active" data-type-id=""><i class="fa-solid fa-store"></i> সব</a>
            @foreach ($restaurantTypes as $type)
                <a href="#" class="chip" data-type-id="{{ $type->id }}"><i class="fa-solid fa-utensils"></i>
                    {{ $type->name }}</a>
            @endforeach
        </div>



        {{-- Distance + sort filter --}}
        <div class="filter-bar">
            <label class="filter-select">
                <i class="fa-solid fa-location-crosshairs"></i>
                <select id="radiusFilter" data-default="{{ \App\DataTables\UserRestaurantsDataTable::RADIUS_KM }}"
                    aria-label="দূরত্ব">
                    @foreach (\App\DataTables\UserRestaurantsDataTable::RADIUS_OPTIONS as $km)
                        <option value="{{ $km }}"
                            {{ $km === \App\DataTables\UserRestaurantsDataTable::RADIUS_KM ? 'selected' : '' }}>
                            {{ $bnDigits($km) }} কিমির মধ্যে</option>
                    @endforeach
                </select>
            </label>

            <label class="filter-select">
                <i class="fa-solid fa-arrow-down-wide-short"></i>
                <select id="sortFilter" data-default="discount" aria-label="সাজান">
                    <option value="discount" selected>বেশি ছাড়</option>
                    <option value="near">কাছের আগে</option>
                    <option value="price">কম দাম</option>
                </select>
            </label>

            <button type="button" id="filterClear" class="filter-clear js-reset-filters d-none" aria-label="ফিল্টার মুছুন"
                title="ফিল্টার মুছুন">
                <span class="fc-ic"><i class="fa-solid fa-rotate-left"></i></span>
                <span class="fc-text">ফিল্টার মুছুন</span>
            </button>
        </div>

        <div class="home-catalog-content">

            <div class="load-wrap is-loading" id="homeWrap">
                <div class="listing-loader">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                </div>

                <div class="load-target">

                    {{-- =====================================================
                 কাছের দোকান — DB theke, default location theke distance
            ====================================================== --}}
                    <div class="section-title-row" id="shopTitle">
                        <h2 style="font-size:1.15rem;">কাছের দোকান <span class="count-chip d-none" id="shopCount"></span>
                        </h2>
                    </div>

                    <div class="chip-scroll" id="shopList">

                        <a href="#" class="shop-card-more d-none" id="shopMoreLink">
                            <span class="ic"><i class="fa-solid fa-arrow-right"></i></span>
                            আরও দেখুন
                        </a>
                    </div>

                    <div class="more-row d-none" id="shopMoreRow">
                        <button type="button" class="load-more-btn" id="shopMore">আরও দেখুন</button>
                    </div>

                    {{-- DataTable: hidden, only used as the data engine. Cards are moved into .chip-scroll above --}}
                    <div class="d-none">
                        {{ $dataTable->table() }}
                    </div>



                    {{-- =====================================================
                 এখন সংগ্রহ করুন — DB theke (food_listings), restaurant-er distance soho
            ====================================================== --}}
                    <div class="section-title-row" id="foodTitle">
                        <h2 style="font-size:1.15rem;">এখন সংগ্রহ করুন <span class="count-chip d-none"
                                id="foodCount"></span></h2>
                    </div>

                    <div class="food-grid pb-4" id="foodGrid"></div>

                    {{-- Load more (pagination-er bodole) --}}
                    <div class="more-row d-none" id="foodMoreRow">
                        <button type="button" class="load-more-btn" id="foodMore">আরও দেখুন</button>
                    </div>

                    {{-- DataTable: hidden data engine for the food cards --}}
                    <div class="d-none">
                        {{ $foodTable->table() }}
                    </div>

                </div>{{-- /.load-target --}}
            </div>{{-- /#homeWrap --}}
        </div>
    </div>

    {{-- Full-page Google Map location picker (pill click korle khole) --}}
    @include('user.partials.location-picker', ['forced' => false])
@endsection

@push('scripts')
    <script>
        var SHOP_PAGE = {{ \App\DataTables\UserRestaurantsDataTable::PAGE_SIZE }};
        var FOOD_PAGE = {{ \App\DataTables\UserFoodListingsDataTable::PAGE_SIZE }};

        // Numbers English-ei thakbe
        window.bn = function(n) {
            return String(n); // English digits
        };

        // chip ba search diye filter kora ache kina
        window.chipSearchActive = function() {
            var q = ($('#searchInput').val() || '').trim();
            return !!($('#category-chips .chip.active').data('type-id') || q);
        };

        // radius / sort / chip / search kono ekta default-er theke alada hole "মুছুন" dekhabe
        window.syncFilterClear = function() {
            var changed = chipSearchActive() ||
                $('#radiusFilter').val() != $('#radiusFilter').data('default') ||
                $('#sortFilter').val() != $('#sortFilter').data('default');
            $('#filterClear').toggleClass('d-none', !changed);
        };

        // Shared empty-state card (radius barano / filter muchhe deoar button soho)
        window.emptyCard = function(icon, title, sub) {
            var r = parseInt($('#radiusFilter').val(), 10);
            var max = parseInt($('#radiusFilter option:last').val(), 10);
            var btns = '';
            if (r < max) {
                btns += '<button type="button" class="no-result-btn js-widen-radius" data-r="' + max +
                    '"><i class="fa-solid fa-expand"></i> ' + bn(max) + ' কিমি পর্যন্ত দেখুন</button>';
            }
            return '<div class="no-result"><div class="no-result-icon"><i class="fa-solid ' + icon + '"></i></div>' +
                '<h5>' + title + '</h5><p>' + sub + '</p>' +
                (btns ? '<div class="no-result-actions">' + btns + '</div>' : '') + '</div>';
        };

        // URL theke initial state (?q= / ?type_id= / ?radius= / ?focus=search) — DataTable init-er AGE
        (function() {
            var p = new URLSearchParams(window.location.search);
            var q = p.get('q') || '',
                t = p.get('type_id') || '',
                r = p.get('radius') || '';
            if (q) {
                $('#searchInput').val(q);
                $('#searchClear').removeClass('d-none');
            }
            if (t) {
                var $c = $('#category-chips .chip[data-type-id="' + t + '"]');
                if ($c.length) {
                    $('#category-chips .chip').removeClass('active');
                    $c.addClass('active');
                }
            }
            if (r && $('#radiusFilter option[value="' + r + '"]').length) {
                $('#radiusFilter').val(r);
            }
            syncFilterClear();
            if (p.get('focus') === 'search') {
                $(function() {
                    $('#searchInput').trigger('focus');
                });
            }
        })();
    </script>

    <script>
        // ---------- দোকান cards ----------
        window.renderShopCards = function(api) {
            var $list = $('#shopList');
            var $more = $list.find('.shop-card-more');
            var rows = api.rows().data();
            var info = api.page.info();
            if (info.start === 0) $list.find('.shop-card-pro, .no-result').remove();
            var expanded = $list.hasClass('is-expanded');
            var left = info.recordsDisplay - (info.start + rows.length);

            $('#shopCount').text(bn(info.recordsDisplay)).toggleClass('d-none', !info.recordsDisplay);

            // prothom obosthay (horizontal scroll) — "আরও দেখুন" card
            $more.toggleClass('d-none', expanded || left <= 0);

            // grid obosthay — niche "আরও দেখুন" button (aro dokan thakle)
            $('#shopMoreRow').toggleClass('d-none', !expanded || left <= 0);

            if (!rows.length) {
                var f = chipSearchActive();
                $(emptyCard('fa-shop',
                    f ? 'কোনো দোকান মেলেনি' : 'কাছাকাছি কোনো দোকান নেই',
                    f ? 'অন্য ক্যাটাগরি বা অন্য নামে খুঁজে দেখুন।' :
                    'আপনার লোকেশনের ' + bn($('#radiusFilter').val()) +
                    ' কিমির মধ্যে এখনো কোনো দোকান যুক্ত হয়নি।'
                )).insertBefore($more);
                return;
            }
            rows.each(function(row) {
                $(row.card).insertBefore($more);
            });
        };

        // ---------- খাবার cards ----------
        window.renderFoodCards = function(api) {
            var $grid = $('#foodGrid');
            var rows = api.rows().data();
            var info = api.page.info();
            if (info.start === 0) $grid.empty();
            var left = info.recordsDisplay - (info.start + rows.length);

            $('#foodCount').text(bn(info.recordsDisplay)).toggleClass('d-none', !info.recordsDisplay);
            $('#foodMoreRow').toggleClass('d-none', left <= 0);

            if (!rows.length) {
                var f = chipSearchActive();
                $grid.append(emptyCard('fa-bowl-food',
                    f ? 'কোনো ফলাফল পাওয়া যায়নি' : 'এখন কোনো খাবার নেই',
                    f ? 'অন্য ক্যাটাগরি বা অন্য শব্দে খুঁজে দেখুন।' :
                    'কাছের দোকানগুলো নতুন অফার দিলে এখানে দেখতে পাবেন। একটু পরে আবার দেখুন।'
                ));
                return;
            }
            rows.each(function(row) {
                $grid.append(row.card);
            });
        };
    </script>

    <script>
        // Shudhu PROTHOM load-e loader: shop + food duita table-er prothom draw shesh hole-i sob ek-sathe dekhabe.
        // Tarpor chip / search / filter / "আরও দেখুন"-e kono loader nai.
        (function() {
            var pending = {
                shopsTable: true,
                foodsTable: true
            };
            var $wrap = $('#homeWrap');
            var shownAt = Date.now();
            var MIN_MS = 150; // fast response-eo loader chokhe pore

            $(document).on('draw.dt error.dt', function(e) {
                var id = e.target.id;
                if (!pending.hasOwnProperty(id) || !pending[id]) return;
                pending[id] = false;
                if (pending.shopsTable || pending.foodsTable) return;
                var wait = Math.max(0, MIN_MS - (Date.now() - shownAt));
                setTimeout(function() {
                    $wrap.removeClass('is-loading');
                }, wait);
            });
        })();

        // Filter / search / "আরও দেখুন" cholar somoy shudhu ager card gulo dim + disabled thake (loader nai)
        (function() {
            var targets = {
                shopsTable: '#shopList .shop-card-pro',
                foodsTable: '#foodGrid'
            };
            $(document).on('preXhr.dt', function(e) {
                var sel = targets[e.target.id];
                if (sel) $(sel).addClass('is-filtering');
            });
            $(document).on('draw.dt error.dt', function(e) {
                var sel = targets[e.target.id];
                if (sel) $(sel).removeClass('is-filtering');
            });
        })();
    </script>

    {{ $dataTable->scripts() }}
    {{ $foodTable->scripts() }}

    <script>
        $(function() {
            // -------- reload (filter bodlale page-size abar shuru-r size-e) --------
            var searchTimer;

            window.reloadListings = function(onlyFoods) {
                syncFilterClear();
                var f = $('#foodsTable').DataTable();
                f.page.len(FOOD_PAGE);
                f.ajax.reload();
                if (onlyFoods) return;
                var s = $('#shopsTable').DataTable();
                $('#shopList').removeClass('is-expanded'); // filter bodlale abar shuru theke
                s.page.len(SHOP_PAGE);
                s.ajax.reload();
            };

            // -------- category chips --------
            $('#category-chips').on('click', '.chip', function(e) {
                e.preventDefault();
                $('#category-chips .chip').removeClass('active');
                $(this).addClass('active');
                reloadListings();
            });

            // -------- distance / sort --------
            $('#radiusFilter').on('change', function() {
                reloadListings();
            });
            $('#sortFilter').on('change', function() {
                reloadListings(true); // sort shudhu khabar-er
            });

            // -------- live search (debounced) + ✕ clear --------
            $('#searchInput').on('input', function() {
                $('#searchClear').toggleClass('d-none', !this.value);
                clearTimeout(searchTimer);
                searchTimer = setTimeout(reloadListings, 300);
            });
            $('#searchClear').on('click', function() {
                clearTimeout(searchTimer);
                $('#searchInput').val('').focus();
                $(this).addClass('d-none');
                reloadListings();
            });

            // -------- সব filter muchhe deoa --------
            $(document).on('click', '.js-reset-filters', function() {
                $('#category-chips .chip').removeClass('active').first().addClass('active');
                $('#searchInput').val('');
                $('#searchClear').addClass('d-none');
                $('#radiusFilter').val($('#radiusFilter').data('default'));
                $('#sortFilter').val($('#sortFilter').data('default'));
                reloadListings();
            });

            // -------- empty state: দূরত্ব baranor button --------
            $(document).on('click', '.js-widen-radius', function() {
                $('#radiusFilter').val($(this).data('r'));
                reloadListings();
            });

            // -------- খাবার: আরও দেখুন --------
            $('#foodMore').on('click', function() {
                var t = $('#foodsTable').DataTable();
                if ($('#foodGrid').hasClass('is-filtering')) return;
                t.page('next').draw('page');
            });

            // -------- দোকান: আরও দেখুন (prottek click-e SHOP_PAGE ta kore barbe) --------
            $('#shopMoreLink, #shopMore').on('click', function(e) {
                e.preventDefault();
                $('#shopList').addClass('is-expanded');
                var t = $('#shopsTable').DataTable();
                if ($('#shopList .shop-card-pro').hasClass('is-filtering')) return;
                t.page('next').draw('page');
            });

            // -------- location pill dropdown --------
            $('#openLocationPicker').on('click', function(e) {
                e.stopPropagation();
                $('#locMenu').toggleClass('d-none');
            });

            // dropdown-er baire click korle bondho
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.loc-dropdown-wrap').length) {
                    $('#locMenu').addClass('d-none');
                }
            });

            // existing location click -> Google Map (pin soho, label edit kora jabe)
            $('.js-edit-location').on('click', function() {
                $('#locMenu').addClass('d-none');
                window.LocationPicker.open({
                    id: $(this).data('id'),
                    label: $(this).data('label'),
                    lat: parseFloat($(this).data('lat')),
                    lng: parseFloat($(this).data('lng'))
                });
            });

            // notun location -> Google Map (faka pin, name box faka)
            $('#addLocationBtn').on('click', function() {
                $('#locMenu').addClass('d-none');
                window.LocationPicker.open();
            });
        });
    </script>
@endpush
