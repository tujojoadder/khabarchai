@extends('user.layouts.app')

@section('title', 'চেকআউট — KhabarChai')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/check-out.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/cart.css') }}">
    <style>
        @media (max-width: 991.98px) {
            body {
                padding-top: 60px;
            }
        }
    </style>
@endpush
@section('content')
    @php
        $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $laterPercent = 100 - $pricing['advance_percent'];
    @endphp

    <div class="mobile-page-topbar">
        <a href="{{ route('user.cart') }}" class="icon-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>চেকআউট</h1>
    </div>

    <div class="container-app mx-auto px-3 px-lg-4 pt-lg-4 pb-4">
        <h1 class="d-none d-lg-block mb-4" style="font-size:1.6rem;">চেকআউট</h1>

        @if ($errors->any())
            <div class="pickup-window-note mb-3">
                <i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}
            </div>
        @endif

        <div class="checkout-grid">
            <div class="form-col">

                <div class="checkout-block">
                    <h2>সংগ্রহের তথ্য</h2>
                    <div class="pickup-info-card">
                        <i class="fa-solid fa-shop"></i>
                        <div>
                            <strong>{{ $shop->name }}</strong>
                            @if ($shop->address)
                                <span>{{ $shop->address }}</span>
                            @endif
                            <span>সংগ্রহের সময়: {{ $food->pickupWindowLabel() }}</span>
                        </div>
                    </div>
                </div>

                <div class="checkout-block">
                    <h2>আপনার আইটেম</h2>
                    <div class="pickup-info-card">
                        <i class="fa-solid fa-bag-shopping"></i>
                        <div>
                            <strong>{{ $food->name }}</strong>
                            <span>{{ $cart->quantity }} × {{ $money($pricing['unit_price']) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Payment method select ekhane nei: SSLCommerz nijer page-e method (bKash/Nagad/card) dekhabe --}}

                <div class="checkout-block">
                    <div class="pickup-window-note">
                        <i class="fa-solid fa-circle-info"></i>
                        বাকি {{ $laterPercent }}% মূল্য দোকানে পিকআপের সময় পরিশোধ করতে হবে
                    </div>
                </div>

            </div>

            <div class="summary-col">
                <div class="breakdown-card">
                    <div class="row-line"><span>সাবটোটাল</span><span>{{ $money($pricing['subtotal']) }}</span></div>
                    <hr>
                    <div class="row-pay-now">
                        <span>এখন পরিশোধ ({{ $pricing['advance_percent'] }}% অগ্রিম)</span>
                        <span>{{ $money($pricing['pay_now']) }}</span>
                    </div>
                    <div class="row-pay-later">
                        <span>পিকআপে পরিশোধ ({{ $laterPercent }}%)</span>
                        <span>{{ $money($pricing['due']) }}</span>
                    </div>
                </div>

                @if ($pricing['below_minimum'])
                    <div class="alert alert-warning mt-3 mb-0">
                        ন্যূনতম অর্ডার {{ $money($pricing['minimum_online']) }}। এর কম মূল্যের অর্ডার করা যায় না, কার্টে
                        পরিমাণ বাড়িয়ে নিন।
                    </div>
                @elseif ($pricing['advance_raised'])
                    <div class="pickup-window-note mt-3">
                        <i class="fa-solid fa-circle-info"></i>
                        ন্যূনতম অনলাইন পেমেন্ট {{ $money($pricing['minimum_online']) }} হওয়ায় এখন এই পরিমাণ পরিশোধ করতে
                        হবে।
                    </div>
                @endif

                <form method="POST" action="{{ route('user.checkout.store', $cart) }}" id="checkout-form">
                    @csrf
                </form>

                <button type="submit" form="checkout-form" class="btn-brand btn-block mt-3 d-none d-lg-block pay-btn"
                    @disabled($pricing['below_minimum'])>
                    অর্ডার নিশ্চিত করুন — {{ $money($pricing['pay_now']) }}
                </button>
            </div>
        </div>
    </div>

    <div class="pay-sticky-bar d-lg-none">
        <div class="total-block">
            <strong>{{ $money($pricing['pay_now']) }}</strong>
            <span>এখন পরিশোধ ({{ $pricing['advance_percent'] }}% অগ্রিম)</span>
        </div>
        <button type="submit" form="checkout-form" class="btn-brand pay-btn" @disabled($pricing['below_minimum'])>অর্ডার নিশ্চিত
            করুন</button>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const $form = $('#checkout-form');
            const $btns = $('.pay-btn');

            // আসল টেক্সট রেখে দিই, Back চাপলে ফেরত দেওয়ার জন্য
            $btns.each(function() {
                $(this).data('orig', $(this).html());
            });

            $form.on('submit', function() {
                // একবার submit হলে আর নয়
                if ($form.data('submitting')) return false;
                $form.data('submitting', true);

                $btns.prop('disabled', true)
                    .html('<i class="fa-solid fa-spinner fa-spin"></i> অর্ডার হচ্ছে…');
            });

            // Back চাপলে (bfcache) বাটন আবার চালু
            $(window).on('pageshow', function(e) {
                if (e.originalEvent && e.originalEvent.persisted) {
                    $form.data('submitting', false);
                    $btns.each(function() {
                        $(this).prop('disabled', false).html($(this).data('orig'));
                    });
                }
            });
        });
    </script>
@endpush
