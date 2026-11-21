@extends('user.layouts.app')

@section('title', 'ফলো করা দোকান — KhabarChai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/following.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/follow-button.css') }}">
    <style>
        /* top-navbar shudhu desktop-e ache, tai mobile-e fixed topbar chhara 35px-i jothesto */
        @media (max-width: 991.98px) {
            body {
                padding-top: 30px;
            }
        }
    </style>
@endpush

@section('content')

    <div class="container-app mx-auto pt-lg-4 pb-4">
        <h1 class="mb-1 px-3 px-lg-0" style="font-size:1.4rem;">ফলো করা দোকান</h1>
        <p class="text-muted-brand mb-3 px-3 px-lg-0" style="font-size:.82rem;">
            <i class="fa-solid fa-store"></i>
            @if ($restaurants->total() > 0)
                আপনি {{ $restaurants->total() }}টি দোকান ফলো করছেন
            @else
                আপনার ফলো করা দোকান এখানে দেখা যাবে
            @endif
        </p>
        @if ($restaurants->isEmpty())
            <div class="follow-empty">
                <i class="fa-regular fa-heart ic"></i>
                <p>এখনো কোনো দোকান ফলো করেননি।</p>
                <a href="{{ route('user.home') }}" class="btn-brand">
                    <i class="fa-solid fa-store"></i>
                    <span>দোকান খুঁজতে যান</span>
                </a>
            </div>
        @else
            <div class="follow-list">
                @foreach ($restaurants as $r)
                    @php
                        $photo = \App\Models\FoodListing::resolveResturantImageUrl($r->logo_url ?: $r->cover_url);

                        // restaurant-card partial-er moto: 1.3 = road factor, 20 = avg km/h
                        $km = (float) $r->distance_km;
                        $tm = max(1, (int) ceil((($km * 1.3) / 20) * 60));
                        $distanceText =
                            ($tm < 60
                                ? $tm . ' মিনিট'
                                : intdiv($tm, 60) . ' ঘণ্টা' . ($tm % 60 ? ' ' . $tm % 60 . ' মিনিট' : '')) . ' দূরে';
                    @endphp

                    <div class="follow-card">
                        <a href="{{ route('user.shop.show', $r->user_name) }}" class="follow-card-hit"
                            aria-label="{{ $r->name }} দেখুন"></a>

                        <div class="follow-card-top">
                            <img src="{{ $photo }}" alt="{{ $r->name }}" loading="lazy">
                            <div class="follow-card-info">
@if($r->trashed() || $r->is_blocked || $r->status!=='approved')<p class="text-muted">দোকানটি বর্তমানে অপ্রাপ্য</p>@endif
                                <span class="follow-status">
                                    <i class="fa-regular fa-clock"></i>
                                    {{ $r->opening_hours ?? 'সময় উল্লেখ নেই' }}
                                </span>
                                <h3>
                                    {{ $r->name }}
                                    @if ($r->status === 'approved')
                                        <i class="fa-solid fa-circle-check verified-tick" title="যাচাইকৃত"></i>
                                    @endif
                                </h3>
                                <span class="follow-meta">
                                    @if ($r->type)
                                        {{ $r->type->name }} ·
                                    @endif
                                    <i class="fa-solid fa-location-dot"></i>{{ $distanceText }}
                                </span>
                            </div>
                        </div>

                        <div class="follow-card-foot">
                            <span class="follow-rating">
                                @if ((int) $r->rating_count > 0)
                                    <i class="fa-solid fa-star"></i>
                                    <strong>{{ number_format((float) $r->rating, 1) }}</strong>
                                    ({{ $r->rating_count }})
                                @else
                                    রেটিং নেই
                                @endif
                            </span>
                            @include('user.partials.follow-button', ['shop' => $r, 'following' => true])
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($restaurants->hasPages())
                <div class="follow-pager">
                    {{ $restaurants->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/user/js/follow.js') }}"></script>
@endpush
