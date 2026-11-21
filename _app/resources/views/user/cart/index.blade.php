@extends('user.layouts.app')

@section('title', 'কার্ট — KhabarChai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/cart.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/food-details.css') }}">
@endpush

@section('content')
    @php $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp

    <div class="mobile-page-topbar">
        <a href="{{ route('user.home') }}" class="icon-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>আপনার কার্ট</h1>
    </div>

    <div class="container-app mx-auto px-3 px-lg-4 pt-lg-4 cart-page-wrap">
        <h1 class="d-none d-lg-block mb-4" style="font-size:1.6rem;">আপনার কার্ট</h1>

        @if ($errors->any())
            <div class="pickup-window-note mb-3">
                <i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}
            </div>
        @endif

        {{-- Empty state: shobsomoy render hoy, AJAX-e last item soriye gele dekhano hoy --}}
        <div id="cart-empty" class="text-center py-5 {{ $items->isEmpty() ? '' : 'd-none' }}">
            <i class="fa-solid fa-basket-shopping" style="font-size:2rem;"></i>
            <p class="mt-3">আপনার কার্ট খালি আছে।</p>
            <a href="{{ route('user.home') }}" class="btn-brand">খাবার খুঁজতে যান</a>
        </div>

        <div id="cart-content" class="{{ $items->isEmpty() ? 'd-none' : '' }}">
            <div class="cart-page-grid">
                <div class="items-col">

                    <div class="pickup-window-note">
                        <i class="fa-solid fa-circle-info"></i>
                        প্রতিটি আইটেমের জন্য আলাদাভাবে পেমেন্ট করতে হবে এবং প্রতিটির সংগ্রহের সময় আলাদা।
                    </div>

                    <div class="cart-list">
                        @foreach ($items as $item)
                            @php
                                $food = $item->foodListing;
                                $shop = $food->restaurant;
                                $ok = $item->isPurchasable();
                                $p = $item->pricing();
                            @endphp

                            <div class="cart-item" style="{{ $ok ? '' : 'opacity:.6;' }}"
                                data-max="{{ max(1, min(99, $food->remaining_quantity)) }}"
                                data-update-url="{{ route('user.cart.update', $item) }}"
                                data-remove-url="{{ route('user.cart.destroy', $item) }}">
                                <div class="cart-thumb">
                                    <img src="{{ $food->image_src }}" alt="{{ $food->name }}">
                                </div>

                                <div class="cart-info">
                                    <span class="shop-line cart-shop"><i class="fa-solid fa-shop"></i>
                                        {{ $shop?->name ?? 'দোকান পাওয়া যায়নি' }}</span>
                                    <h3>{{ $food->name }}</h3>
                                    <div class="cart-price">{{ $money($food->discounted_price) }}
                                        <span class="old">{{ $money($food->original_price) }}</span>
                                    </div>
                                    <span class="shop-line cart-time"><i class="fa-regular fa-clock"></i>
                                        {{ $food->pickupWindowLabel() }}</span>

                                    {{-- Dutoi render hoy; AJAX response onujayi dekhano/lukano hoy --}}
                                    <span class="shop-line js-pricing {{ $ok ? '' : 'd-none' }}">
                                        মোট {{ $money($p['subtotal']) }} · অগ্রিম {{ $p['advance_percent'] }}%
                                        = {{ $money($p['advance']) }}
                                    </span>
                                    <a href="{{ route('user.checkout', $item) }}"
                                        class="btn-pay mt-2 js-pay {{ $ok ? '' : 'd-none' }}">
                                        <i class="fa-solid fa-lock"></i> পেমেন্ট করুন
                                    </a>
                                    <span class="shop-line js-unavailable {{ $ok ? 'd-none' : '' }}">
                                        <i class="fa-solid fa-ban"></i> অনুপলব্ধ
                                    </span>
                                </div>

                                <div class="cart-actions">
                                    <button type="button" class="remove-btn" aria-label="সরান">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                    <div class="qty-stepper">
                                        <button type="button" data-step="minus" aria-label="কমান">−</button>
                                        <span class="qty-value">{{ $item->quantity }}</span>
                                        <button type="button" data-step="plus" aria-label="বাড়ান">+</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="summary-col">
                    <div class="summary-card mt-sm-2 mt-lg-0">
                        <div class="row-line"><span>কার্টে আইটেম</span><span><span
                                    id="cart-count-text">{{ $items->count() }}</span>টি</span></div>
                        <hr>
                        <div class="pickup-window-note mb-0">
                            <i class="fa-solid fa-circle-info"></i>
                            পেমেন্টে মূল্যের {{ $advancePercent }}% অগ্রিম দিতে হবে, বাকিটা দোকানে সংগ্রহের সময়।
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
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

        .cart-item.is-busy {
            pointer-events: none;
        }

        .qty-stepper button:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        /* ---------- Alada payment button (kom padding) ---------- */
        .btn-pay {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            background: var(--color-primary);
            color: #fff;
            border: 0;
            border-radius: var(--radius-pill);
            padding: .5rem 1.2rem;
            font-size: .9rem;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(166, 54, 44, .22);
            transition: background-color .18s, transform .12s;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        .btn-pay:hover {
            background: var(--color-primary-dark);
            color: #fff;
        }

        .btn-pay:active {
            transform: scale(.97);
        }

        .btn-pay i {
            font-size: .8rem;
        }

        /* page-er niche bottom-nav er jonno jayga */
        .cart-page-wrap {
            padding-bottom: 1.5rem;
        }

        @media (max-width: 991.98px) {
            .cart-page-wrap {
                padding-bottom: calc(5.5rem + env(safe-area-inset-bottom));
            }
        }

        /* ---------- Chhoto screen: app-er moto compact card ----------
                   Layout:
                   [thumb] dokan ............ [trash]
                   [thumb] khabar-er nam
                   [thumb] ৳100 ৳150 ........ [ - 1 + ]
                   [ shongroho-er somoy                 ]
                   [ mot / ogrim                        ]
                   [        পেমেন্ট করুন                 ]
                */
        @media (max-width: 575.98px) {
            .cart-list {
                gap: .75rem;
            }

            .cart-item {
                display: grid;
                grid-template-columns: 72px minmax(0, 1fr) auto;
                grid-template-areas:
                    "thumb shop  remove"
                    "thumb name  name"
                    "thumb price step"
                    "time  time  time"
                    "calc  calc  calc"
                    "pay   pay   pay";
                column-gap: .75rem;
                row-gap: .15rem;
                padding: .8rem;
                border-radius: 16px;
            }

            /* wrapper gulo shoriye child-gulo ke grid item banano */
            .cart-item .cart-info,
            .cart-item .cart-actions {
                display: contents;
            }

            .cart-item .cart-thumb {
                grid-area: thumb;
                width: 72px;
                height: 72px;
                align-self: start;
                border-radius: 12px;
            }

            .cart-item .cart-shop {
                grid-area: shop;
                font-size: .76rem;
                align-self: center;
                min-width: 0;
            }

            .cart-item .remove-btn {
                grid-area: remove;
                align-self: start;
                justify-self: end;
                width: 36px;
                height: 36px;
                margin: -4px -4px 0 0;
            }

            .cart-item .cart-info h3 {
                grid-area: name;
                margin: 0;
                font-size: 1rem;
                line-height: 1.3;
            }

            .cart-item .cart-price {
                grid-area: price;
                align-self: center;
                font-size: 1rem;
            }

            .cart-item .cart-actions .qty-stepper {
                grid-area: step;
                align-self: center;
                justify-self: end;
                transform: none;
            }

            .cart-item .qty-stepper button {
                width: 36px;
                height: 36px;
                font-size: 1.05rem;
                touch-action: manipulation;
                -webkit-tap-highlight-color: transparent;
            }

            .cart-item .qty-value {
                min-width: 26px;
                font-size: .95rem;
            }

            .cart-item .cart-time {
                grid-area: time;
                margin-top: .6rem;
                font-size: .78rem;
                color: var(--color-text-muted);
            }

            .cart-item .js-pricing {
                grid-area: calc;
                margin-top: .25rem;
                font-size: .8rem;
                background: var(--color-surface-2);
                border: 1px solid var(--color-border);
                border-radius: 10px;
                padding: .45rem .7rem;
            }

            .cart-item .js-pay {
                grid-area: pay;
                width: 100%;
                min-height: 44px;
                margin-top: .6rem !important;
                font-size: .95rem;
            }

            .cart-item .js-unavailable {
                grid-area: pay;
                justify-content: center;
                margin-top: .6rem;
            }
        }
    </style>
    <script>
        $(function() {
            const token = '{{ csrf_token() }}';
            const $list = $('.cart-list');

            // ---------- helpers ----------
            function toast(msg, isError) {
                let $wrap = $('.ub-toast-wrap');
                if (!$wrap.length) $wrap = $('<div class="ub-toast-wrap"></div>').appendTo('body');
                const $t = $('<div class="ub-toast"></div>').toggleClass('error', !!isError).text(msg).appendTo(
                    $wrap);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function setCount(n) {
                $('#cart-count-text').text(n);
                // layout-er setCartCount: number update + 0 hole badge lukay
                window.setCartCount(n);
            }

            function syncStepper($item) {
                const q = parseInt($item.find('.qty-value').text(), 10);
                const max = parseInt($item.attr('data-max'), 10);
                $item.find('[data-step="minus"]').prop('disabled', q <= 1);
                $item.find('[data-step="plus"]').prop('disabled', q >= max);
            }

            function render($item, d) {
                $item.attr('data-max', d.max);
                $item.find('.qty-value').text(d.quantity);
                $item.css('opacity', d.purchasable ? '' : '.6');
                $item.find('.js-pricing').text(d.line_text).toggleClass('d-none', !d.purchasable);
                $item.find('.js-pay').toggleClass('d-none', !d.purchasable);
                $item.find('.js-unavailable').toggleClass('d-none', d.purchasable);
                syncStepper($item);
                setCount(d.count);
            }

            function send(method, url, data) {
                return $.ajax({
                    url: url,
                    method: 'POST',
                    dataType: 'json',
                    data: Object.assign({
                        _method: method,
                        _token: token
                    }, data || {})
                });
            }

            function failMessage(xhr) {
                if (xhr.status === 419 || xhr.status === 401) {
                    setTimeout(() => location.reload(), 1200);
                    return 'সেশন শেষ হয়ে গেছে, পেজ রিলোড হচ্ছে…';
                }
                const j = xhr.responseJSON || {};
                if (j.errors) return Object.values(j.errors)[0][0];
                return j.message || 'কিছু একটা সমস্যা হয়েছে, আবার চেষ্টা করুন।';
            }

            function removeRow($item, count) {
                $item.slideUp(180, function() {
                    $(this).remove();
                    setCount(count);
                    if (!$list.children('.cart-item').length) {
                        $('#cart-content').addClass('d-none');
                        $('#cart-empty').removeClass('d-none');
                    }
                });
            }

            $list.children('.cart-item').each(function() {
                syncStepper($(this));
            });

            // ---------- quantity +/- ----------
            $list.on('click', '.qty-stepper button', function() {
                const $item = $(this).closest('.cart-item');
                if ($item.hasClass('is-busy')) return;

                const cur = parseInt($item.find('.qty-value').text(), 10);
                const max = parseInt($item.attr('data-max'), 10);
                const next = $(this).data('step') === 'plus' ? cur + 1 : cur - 1;

                if (next < 1 || next > max) return;

                $item.addClass('is-busy');
                $item.find('.qty-value').text(next); // optimistic
                syncStepper($item);

                send('PATCH', $item.data('update-url'), {
                        quantity: next
                    })
                    .done(function(d) {
                        render($item, d);
                        if (d.quantity < next) toast('স্টকে সর্বোচ্চ ' + d.quantity + 'টি আছে।', true);
                    })
                    .fail(function(xhr) {
                        $item.find('.qty-value').text(cur); // revert
                        syncStepper($item);
                        if (xhr.status === 404) return removeRow($item, $list.children('.cart-item')
                            .length - 1);
                        toast(failMessage(xhr), true);
                    })
                    .always(() => $item.removeClass('is-busy'));
            });

            // ---------- remove ----------
            $list.on('click', '.remove-btn', function() {
                const $item = $(this).closest('.cart-item');
                if ($item.hasClass('is-busy')) return;

                $item.addClass('is-busy').css('opacity', '.5');

                send('DELETE', $item.data('remove-url'))
                    .done(function(d) {
                        removeRow($item, d.count);
                        toast(d.message);
                    })
                    .fail(function(xhr) {
                        if (xhr.status === 404) { // age-i muchhe geche (onno tab-e)
                            return removeRow($item, $list.children('.cart-item').length - 1);
                        }
                        $item.removeClass('is-busy').css('opacity', '');
                        toast(failMessage(xhr), true);
                    });
            });
        });
    </script>
@endpush
