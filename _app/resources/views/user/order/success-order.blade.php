@extends('user.layouts.app')

@section('title', 'অর্ডার সফল — KhabarChai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/order-success.css') }}">
    <style>
        body {
            padding-top: calc(var(--top-nav-h) + 10px);
            padding-bottom: calc(var(--bottom-nav-h) + 10px);
        }
        @media (max-width: 991.98px) {
            body { padding-top: 20px; }
        }
    </style>
@endpush
@section('content')
    @php
        $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $paid = $order->payment_status === 'paid';
    @endphp

    <div class="success-shell">
        <div class="success-icon"><i class="fa-solid fa-check"></i></div>
        <h1>অর্ডার নিশ্চিত হয়েছে!</h1>
        <p>
            @if ($paid)
                আপনার {{ $order->advance_percent }}% অগ্রিম পেমেন্ট সফলভাবে সম্পন্ন হয়েছে। নিচের কোডটি দোকানে দেখিয়ে বাকি
                {{ 100 - $order->advance_percent }}% পরিশোধ করে খাবার সংগ্রহ করুন।
            @else
                নিচের কোডটি দোকানে দেখিয়ে মূল্য পরিশোধ করে খাবার সংগ্রহ করুন।
            @endif
        </p>

        <div class="pickup-code-card">
            <span class="label">পিকআপ কোড</span>
            <div class="code-row">
                <span class="code-value" id="pickup-code">{{ $order->pickup_code }}</span>
                <button type="button" class="copy-btn" id="copy-code" aria-label="কোড কপি করুন">
                    <i class="fa-regular fa-copy"></i>
                </button>
            </div>
        </div>

        <div class="order-detail-list">
            <div class="detail-row">
                <i class="fa-solid fa-bag-shopping"></i>
                <div>
                    <strong>{{ $order->food_name }} × {{ $order->quantity }}</strong>
                    <span>মোট {{ $money($order->subtotal) }}</span>
                </div>
            </div>
            <div class="detail-row">
                <i class="fa-solid fa-shop"></i>
                <div>
                    <strong>{{ $order->restaurant?->name }}</strong>
                    @if ($order->restaurant?->address)
                        <span>{{ $order->restaurant->address }}</span>
                    @endif
                </div>
            </div>
            <div class="detail-row">
                <i class="fa-regular fa-clock"></i>
                <div>
                    <strong>সংগ্রহের সময়</strong>
                    <span>{{ $order->pickupWindowLabel() }}</span>
                </div>
            </div>
            <div class="detail-row">
                <i class="fa-solid fa-money-bill-wave"></i>
                <div>
                    <strong>পিকআপে পরিশোধ করতে হবে</strong>
                    <span>
                        {{ $money($order->amountDueAtPickup()) }}
                        @if ($paid)
                            (মোট {{ $money($order->subtotal) }}-এর বাকি {{ 100 - $order->advance_percent }}%)
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="success-actions">
            <a href="{{ route('user.orders') }}" class="btn-brand btn-block">অর্ডার দেখুন</a>
            <a href="{{ route('user.home') }}" class="btn-ghost-brand btn-block">হোমে ফিরে যান</a>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            function showCopied($btn) {
                $btn.html('<i class="fa-solid fa-check"></i>');
                setTimeout(() => {
                    $btn.html('<i class="fa-regular fa-copy"></i>');
                }, 1500);
            }

            // Clipboard API na thakle (http ba purano browser) textarea diye fallback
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

            $('#copy-code').on('click', function() {
                const $btn = $(this);
                const code = $('#pickup-code').text().trim();

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(code)
                        .then(() => showCopied($btn))
                        .catch(() => {
                            if (fallbackCopy(code)) showCopied($btn);
                        });
                } else if (fallbackCopy(code)) {
                    showCopied($btn);
                }
            });
        });
    </script>
@endpush
