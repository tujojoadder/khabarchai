@extends('user.layouts.app')

@section('title', 'আমার অর্ডার — KhabarChai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/orders.css') }}">
    <style>
        /* top-navbar shudhu desktop-e ache, tai mobile-e fixed topbar chhara 35px-i jothesto */
        @media (max-width: 991.98px) {
            body {
                padding-top: 30px;
            }
        }

        /* order-card-top ekhon restaurant-er link */
        a.order-card-top {
            color: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        a.order-card-top:hover h3 {
            color: var(--color-primary);
        }
    </style>
@endpush

@section('content')
    @php
        $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $labels = [
            'upcoming' => 'সংগ্রহের অপেক্ষায়',
            'done' => 'সম্পন্ন',
            'expired' => 'মেয়াদ উত্তীর্ণ',
            'refund' => 'টাকা ফেরত পাবেন',
        ];
    @endphp



    <div class="container-app mx-auto pt-lg-4 pb-4">
        <h1 class="mb-1 px-3 px-lg-0" style="font-size:1.4rem;">আমার অর্ডার</h1>
        <p class="text-muted-brand mb-3 px-3 px-lg-0" style="font-size:.82rem;">
            <i class="fa-regular fa-clock"></i> আজকের অর্ডার ও গত ৭ দিনের টাকা ফেরত পাওয়া বাকি আছে এমন অর্ডার দেখুন।
        </p>

        <div class="orders-tabs" id="orders-tabs">
            <button type="button" class="active" data-filter="all">সব</button>
            <button type="button" data-filter="upcoming">সংগ্রহের অপেক্ষায়</button>
            <button type="button" data-filter="done">সম্পন্ন</button>
            <button type="button" data-filter="expired">মেয়াদ উত্তীর্ণ</button>
            @if ($orders->contains('payment_status', 'refund_due'))
                <button type="button" data-filter="refund">টাকা ফেরত</button>
            @endif
        </div>

        <div class="order-list" id="order-list">
            @foreach ($orders as $order)
                @php
                    $isRefund = $order->payment_status === 'refund_due';
                    // no_show (paid kintu keu nite ashe ni) = 'expired' hishebe dekhabe, displayStatus() ja-i dik na kno
                    $s = $isRefund ? 'refund' : ($order->status === 'no_show' ? 'expired' : $order->displayStatus()); // upcoming | done | expired | refund
                    $paid = $order->payment_status === 'paid';
                    $dueText = $money($order->amountDueAtPickup());
                    $shopUrl = $order->restaurant ? route('user.shop.show', $order->restaurant->user_name) : null;
                    $topTag = $shopUrl ? 'a' : 'div';
                    if ($paid) {
                        $dueText .=
                            ' (মোট ' . $money($order->subtotal) . '-এর বাকি ' . (100 - $order->advance_percent) . '%)';
                    }
                @endphp
                <div class="order-card" data-status="{{ $s }}">
                    <{{ $topTag }} class="order-card-top"
                        @if ($shopUrl) href="{{ $shopUrl }}" title="{{ $order->restaurant->name }} দেখুন" @endif>
                        <img src="{{ $order->imageSrc() }}" alt="{{ $order->food_name }}">
                        <div class="order-card-info">
                            <span class="order-status {{ $s }}">{{ $isRefund && $order->isRefunded() ? 'টাকা ফেরত দেওয়া হয়েছে' : $labels[$s] }}</span>
                            <h3>{{ $order->food_name }} × {{ $order->quantity }}</h3>
                            <span>{{ $order->restaurant?->name }} · {{ $order->pickupWindowLabel() }}</span>
                        </div>
                        </{{ $topTag }}>
                        <div class="order-card-foot">
                            <strong>{{ $money($order->subtotal) }}</strong>
                            @if ($isRefund)
                                {{-- Taka kete gechhe kintu order fulfil hoyni: pickup code nei, shudhu refund note --}}
                                <span class="text-muted-brand" style="font-size:.8rem;">
                                    <i class="fa-solid fa-circle-info"></i>
                                    @if ($order->isRefunded())
                                        {{ $money($order->advance_amount) }} ফেরত দেওয়া হয়েছে। রেফারেন্স: {{ $order->refund_reference }}
                                    @else
                                        অর্ডার সম্পন্ন হয়নি। {{ $money($order->advance_amount) }} ফেরত দেওয়া হবে।
                                    @endif
                                </span>
                            @elseif ($s === 'done' && $order->restaurant)
                                <a href="{{ route('user.shop.show', $order->restaurant->user_name) }}">আবার অর্ডার করুন</a>
                            @else
                                {{-- upcoming + expired dutoi-te code dekha jabe. JS na cholle success page-e jabe --}}
                                <a href="{{ route('user.order.success', $order->id) }}" class="js-show-code"
                                    data-code="{{ $order->pickup_code }}"
                                    data-food="{{ $order->food_name }} × {{ $order->quantity }}"
                                    data-shop="{{ $order->restaurant?->name }}"
                                    data-address="{{ $order->restaurant?->address }}"
                                    data-window="{{ $order->pickupWindowLabel() }}" data-due="{{ $dueText }}"
                                    data-expired="{{ $s === 'expired' ? 1 : 0 }}">পিকআপ কোড দেখুন</a>
                            @endif
                        </div>
                </div>
            @endforeach
        </div>

        <div class="empty-state {{ $orders->isEmpty() ? '' : 'd-none' }}" id="empty-state">
            <i class="fa-regular fa-folder-open"></i>
            <p>{{ $orders->isEmpty() ? 'আজকের কোনো অর্ডার বা গত ৭ দিনের টাকা ফেরত বাকি অর্ডার নেই।' : 'এই ক্যাটাগরিতে কোনো অর্ডার নেই।' }}</p>
            <a href="{{ route('user.home') }}" class="btn-brand">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>খাবার খুঁজতে যান</span>
                <i class="fa-solid fa-arrow-right btn-arrow"></i>
            </a>
        </div>
    </div>

    {{-- ===== Pickup code modal (mobile-e niche theke uthbe, bottom-sheet-er moto) ===== --}}
    <div class="modal fade" id="codeModal" tabindex="-1" aria-labelledby="codeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content pc-modal">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title" id="codeModalTitle">পিকআপ কোড</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="বন্ধ করুন"></button>
                </div>
                <div class="modal-body pt-2">
                    <div class="pc-expired-note d-none" id="pc-expired">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        এই অর্ডারের সংগ্রহের সময় শেষ হয়ে গেছে।
                    </div>

                    <div class="pc-code-card">
                        <span class="pc-label">আপনার পিকআপ কোড</span>
                        <div class="pc-code-row">
                            <span class="pc-code" id="pc-code"></span>
                            <button type="button" class="pc-copy" id="pc-copy" aria-label="কোড কপি করুন">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </div>
                    </div>

                    <div class="pc-rows">
                        <div class="pc-row">
                            <i class="fa-solid fa-bag-shopping"></i>
                            <div><strong id="pc-food"></strong></div>
                        </div>
                        <div class="pc-row">
                            <i class="fa-solid fa-shop"></i>
                            <div><strong id="pc-shop"></strong><span id="pc-address"></span></div>
                        </div>
                        <div class="pc-row">
                            <i class="fa-regular fa-clock"></i>
                            <div><strong>সংগ্রহের সময়</strong><span id="pc-window"></span></div>
                        </div>
                        <div class="pc-row">
                            <i class="fa-solid fa-money-bill-wave"></i>
                            <div><strong>পিকআপে পরিশোধ করতে হবে</strong><span id="pc-due"></span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <style>
        /* orders.css-e 'expired' status-er style na thakle eta kaj korbe */
        .order-status.expired {
            background: var(--color-surface-2);
            color: var(--color-text-muted);
        }

        /* refund_due order: taka ferot paben */
        .order-status.refund {
            background: #fff4e0;
            color: #8a4b00;
        }

        /* ---------- Pickup code modal ---------- */
        .pc-modal {
            border: 0;
            border-radius: 20px;
        }

        .pc-modal .modal-title {
            font-size: 1.05rem;
            font-weight: 700;
        }

        .pc-expired-note {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-size: .82rem;
            color: #8a4b00;
            background: #fff4e0;
            border: 1px solid #f3dcae;
            border-radius: 12px;
            padding: .6rem .8rem;
            margin-bottom: .9rem;
        }

        .pc-code-card {
            text-align: center;
            background: var(--color-primary-tint);
            border: 1px dashed var(--color-primary);
            border-radius: 16px;
            padding: 1rem .8rem;
            margin-bottom: 1rem;
        }

        .pc-label {
            display: block;
            font-size: .78rem;
            color: var(--color-text-muted);
            margin-bottom: .3rem;
        }

        .pc-code-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .6rem;
        }

        .pc-code {
            font-size: 1.9rem;
            font-weight: 700;
            letter-spacing: .12em;
            color: var(--color-primary);
            user-select: all;
        }

        .pc-copy {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid var(--color-border);
            background: var(--color-surface);
            color: var(--color-primary);
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .pc-rows {
            display: flex;
            flex-direction: column;
            gap: .85rem;
        }

        .pc-row {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
        }

        .pc-row>i {
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            border-radius: 50%;
            background: var(--color-primary-tint);
            color: var(--color-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .82rem;
        }

        .pc-row strong {
            display: block;
            font-size: .9rem;
        }

        .pc-row span {
            display: block;
            font-size: .8rem;
            color: var(--color-text-muted);
        }

        .pc-row span:empty {
            display: none;
        }


        /* ---------- Empty state: icon circle (no animation) ---------- */
        .empty-state i.fa-folder-open {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: var(--color-primary-tint, #f6ebe8);
            color: var(--color-primary);
            font-size: 2rem;
            margin-bottom: 1.1rem;
        }

        /* ---------- Empty state: CTA button (same color as active tab) ---------- */
        .empty-state .btn-brand {
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.7rem 1.5rem;
            border: 1.5px solid var(--color-primary);
            border-radius: var(--radius-pill, 999px);
            background: var(--color-primary);
            color: #fff;
            font-weight: 600;
            font-size: 0.88rem;
            text-decoration: none;
            box-shadow: 0 6px 16px -6px var(--color-primary);
            transition: transform 0.2s var(--ease, ease),
                box-shadow 0.2s var(--ease, ease);
        }

        /* shine effect */
        .empty-state .btn-brand::before {
            content: "";
            position: absolute;
            top: 0;
            left: -75%;
            width: 50%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.35), transparent);
            transform: skewX(-20deg);
            transition: left 0.6s var(--ease, ease);
        }

        .empty-state .btn-brand:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px -6px var(--color-primary);
            color: #fff;
        }

        .empty-state .btn-brand:hover::before {
            left: 130%;
        }

        .empty-state .btn-brand:active {
            transform: translateY(0) scale(0.97);
        }

        /* button-er vitorer icon e folder icon er style jeno na lage */
        .empty-state .btn-brand i {
            font-size: 0.9rem;
            margin-bottom: 0;
            width: auto;
            height: auto;
            background: none;
            color: #fff;
        }

        .empty-state .btn-brand .btn-arrow {
            font-size: 0.8rem;
            transition: transform 0.2s var(--ease, ease);
        }

        .empty-state .btn-brand:hover .btn-arrow {
            transform: translateX(4px);
        }

        /* chhoto screen: niche theke uthbe (bottom sheet) */
        @media (max-width: 575.98px) {
            #codeModal .modal-dialog {
                margin: 0;
                min-height: 100%;
                display: flex;
                align-items: flex-end;
            }

            #codeModal.fade .modal-dialog {
                transform: translateY(100%);
            }

            #codeModal.show .modal-dialog {
                transform: none;
            }

            #codeModal .modal-content {
                width: 100%;
                border-radius: 22px 22px 0 0;
                padding-bottom: env(safe-area-inset-bottom);
            }
        }
    </style>
    <script>
        $(function() {
            // ---------- Tabs ----------
            $('#orders-tabs button').on('click', function() {
                $('#orders-tabs button').removeClass('active');
                $(this).addClass('active');
                const filter = $(this).data('filter');
                let visibleCount = 0;
                $('.order-card').each(function() {
                    const show = filter === 'all' || $(this).data('status') === filter;
                    $(this).toggle(show);
                    if (show) visibleCount++;
                });
                $('#empty-state').toggleClass('d-none', visibleCount > 0);
            });

            // ---------- Pickup code modal ----------
            const modal = new bootstrap.Modal(document.getElementById('codeModal'));

            $(document).on('click', '.js-show-code', function(e) {
                e.preventDefault();
                const $a = $(this);

                $('#pc-code').text($a.attr('data-code'));
                $('#pc-food').text($a.attr('data-food'));
                $('#pc-shop').text($a.attr('data-shop'));
                $('#pc-address').text($a.attr('data-address') || '');
                $('#pc-window').text($a.attr('data-window'));
                $('#pc-due').text($a.attr('data-due'));
                $('#pc-expired').toggleClass('d-none', $a.attr('data-expired') !== '1');
                $('#pc-copy').html('<i class="fa-regular fa-copy"></i>');

                modal.show();
            });

            // ---------- Copy ----------
            function showCopied() {
                const $button = $('#pc-copy');

                $button.html('<i class="fa-solid fa-check"></i>');

                setTimeout(function() {
                    $button.html('<i class="fa-regular fa-copy"></i>');
                }, 1500);
            }

            function fallbackCopy(text) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                let ok = false;
                try {
                    ok = document.execCommand('copy');
                } catch (e) {}
                document.body.removeChild(ta);
                return ok;
            }

            $('#pc-copy').on('click', function() {
                const code = $('#pc-code').text().trim();
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(code).then(showCopied).catch(() => {
                        if (fallbackCopy(code)) showCopied();
                    });
                } else if (fallbackCopy(code)) {
                    showCopied();
                }
            });
        });
    </script>
@endpush
