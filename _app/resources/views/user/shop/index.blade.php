@extends('user.layouts.app')

@section('title', $restaurant->name . ' — KhabarChai')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/shop-profile.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/follow-button.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/rating.css') }}">
    <style>
        @media (max-width: 991.98px) {
            body {
                padding-top: 60px;
            }
        }
    </style>
@endpush
@php
    $cover = \App\Models\FoodListing::resolveResturantCoverImageUrl($restaurant->cover_url);
    $logo = \App\Models\FoodListing::resolveResturantImageUrl($restaurant->logo_url);

    // distance -> travel time (food-card / restaurant-card-er moto same formula)
    $km = (float) $restaurant->distance_km;
    $tm = max(1, (int) ceil((($km * 1.3) / 20) * 60));
    $timeText = $tm < 60 ? $tm . ' মিনিট' : intdiv($tm, 60) . ' ঘণ্টা' . ($tm % 60 ? ' ' . $tm % 60 . ' মিনিট' : '');
    $kmText = $km < 1 ? round($km * 1000) . ' মি' : number_format($km, 1) . ' কিমি';
    $distanceText = $timeText . ' · ' . $kmText . ' দূরে';

    // ---- Hardcoded (DB-te column nei) ----
    $ratingCount = (int) $restaurant->rating_count;
    $ratingAvg = $ratingCount > 0 ? number_format((float) $restaurant->rating, 1) : null;
    $openReviews = request()->has('page') || $errors->any() || session('rating_status');
    $hoursFull = $restaurant->opening_hours ? 'প্রতিদিন ' . $restaurant->opening_hours : 'সময় উল্লেখ নেই';
    $description =
        $restaurant->description ?:
        'বিশেষ দামে মানসম্মত খাবার ও পণ্য অফার করে, যাতে আপনি সাশ্রয়ী মূল্যে পছন্দের খাবার উপভোগ করতে পারেন।';
    // ---- Follow ----
    $fmt = fn($n) => $n >= 1000 ? rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'k' : (string) $n;
    $followers = $fmt($followersCount);
    $followUrl = route('user.shop.follow', $restaurant->user_name);

    $mapUrl =
        $restaurant->latitude && $restaurant->longitude
            ? 'https://www.google.com/maps/dir/?api=1&destination=' .
                $restaurant->latitude .
                ',' .
                $restaurant->longitude
            : '#';
    $tel = $restaurant->phone ? 'tel:' . preg_replace('/[^\d+]/', '', $restaurant->phone) : '#';
@endphp

@section('content')
    <div class="mobile-page-topbar">
        <a href="{{ url()->previous() }}" class="icon-btn">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <h1 id="mTopbarTitle">{{ $restaurant->name }}</h1>
    </div>
    <div class="container-app mx-auto pb-4">

        <div class="shop-cover-wrap">
            <img id="shopCover" src="{{ $cover }}" alt="{{ $restaurant->name }}">
            <div class="shop-cover-fade"></div>
            <div class="shop-cover-actions">
                <a href="{{ route('user.home') }}" class="icon-btn d-none d-lg-inline-flex"><i
                        class="fa-solid fa-arrow-left"></i></a>
                <span></span>

            </div>
        </div>

        <div class="shop-id-card">
            <div class="shop-id-top">
                <img id="shopLogo" class="shop-logo" src="{{ $logo }}" alt="{{ $restaurant->name }}">
                <div class="shop-id-name-row">
                    <h1><span id="shopName">{{ $restaurant->name }}</span>
                        @if ($restaurant->status === 'approved')
                            <i class="fa-solid fa-circle-check verified-tick" title="যাচাইকৃত দোকান"></i>
                        @endif
                    </h1>
                    @if ($restaurant->type)
                        <span class="shop-category-tag">{{ $restaurant->type->name }}</span>
                    @endif
                    <span class="stars"><i class="fa-solid fa-star"></i>
                        @if ($ratingAvg)
                            <strong>{{ $ratingAvg }}</strong> ({{ $ratingCount }} রিভিউ)
                        @else
                            <strong>নতুন</strong>
                        @endif
                    </span>
                </div>
                @include('user.partials.follow-button', ['shop' => $restaurant, 'following' => $isFollowing])
            </div>

            <div class="shop-contact-row">
                <a href="{{ $tel }}" class="shop-contact-btn call">
                    <span class="sc-icon"><i class="fa-solid fa-phone"></i></span>
                    <span class="sc-text"><strong>কল করুন</strong><small>কথা বলতে</small></span>
                </a>
                <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="shop-contact-btn route">
                    <span class="sc-icon"><i class="fa-solid fa-diamond-turn-right"></i></span>
                    <span class="sc-text"><strong>রাস্তা দেখুন</strong><small>গুগল ম্যাপে</small></span>
                </a>
            </div>
        </div>

        <div class="shop-stats-strip shadow-sm">
            <div class="sstat"><strong>{{ number_format($stats['offers']) }}</strong><span>মোট অফার</span></div>
            <div class="sstat"><strong>{{ number_format($stats['collected']) }}</strong><span>সফল পিকআপ</span></div>
            <div class="sstat"><strong id="followersCount">{{ $followers }}</strong><span>অনুসরণকারী</span></div>
        </div>

        <div class="shop-info-card">
            <div class="shop-info-row">
                <i class="fa-solid fa-location-dot"></i>
                <div><strong>ঠিকানা</strong><span>{{ $restaurant->address ?: '—' }}</span></div>
            </div>
            <div class="shop-info-row">
                <i class="fa-regular fa-clock"></i>
                <div><strong>খোলার সময়</strong><span>{{ $hoursFull }}</span></div>
            </div>
            <div class="shop-info-row">
                <i class="fa-solid fa-phone"></i>
                <div><strong>ফোন নম্বর</strong><span>{{ $restaurant->phone ?: '—' }}</span></div>
            </div>
        </div>

        <div class="shop-tabs">
            <button type="button" class="{{ $openReviews ? '' : 'active' }}" data-tab="live">এখন সংগ্রহ করুন</button>
            <button type="button" class="{{ $openReviews ? 'active' : '' }}" data-tab="reviews">রিভিউ
                ({{ $ratingCount }})</button>
            <button type="button" data-tab="about">সম্পর্কে</button>
        </div>

        <div class="shop-tab-panel {{ $openReviews ? '' : 'active' }}" data-panel="live">
            <div class="food-grid" id="shopFoodGrid">
                @forelse ($foods as $f)
                    @include('user.home.partials.food-card', ['f' => $f])
                @empty
                    <p class="text-center text-muted py-4 mb-0" style="grid-column:1/-1;">
                        এই মুহূর্তে এই দোকানে কোনো অফার নেই।
                    </p>
                @endforelse
            </div>
            <div class="mt-3">{{ $foods->links() }}</div>
        </div>
        <div class="shop-tab-panel {{ $openReviews ? 'active' : '' }}" data-panel="reviews" id="reviews">

            {{-- Summary --}}
            <div class="rv-summary">
                <div class="rv-score">
                    <strong>{{ $ratingAvg ?? '০.০' }}</strong>
                    @include('user.shop.partials.stars', ['value' => (float) $restaurant->rating])
                    <small>{{ $ratingCount }}টি রিভিউ</small>
                </div>
                <div class="rv-bars">
                    @for ($i = 5; $i >= 1; $i--)
                        @php
                            $cnt = (int) ($dist[$i] ?? 0);
                            $pct = $ratingCount > 0 ? round(($cnt / $ratingCount) * 100) : 0;
                        @endphp
                        <div class="rv-bar-row">
                            <span>{{ $i }} <i class="fa-solid fa-star"></i></span>
                            <div class="rv-bar"><i style="width: {{ $pct }}%"></i></div>
                            <em>{{ $cnt }}</em>
                        </div>
                    @endfor
                </div>
            </div>

            @if (session('rating_status'))
                <div class="rv-alert"><i class="fa-solid fa-circle-check"></i> {{ session('rating_status') }}</div>
            @endif

            {{-- Review form: shudhu je user ei dokan theke order korechhe --}}
            @if ($canRate)
                <div class="rv-form-card">
                    <h3>{{ $myRating ? 'আপনার রিভিউ আপডেট করুন' : 'আপনার অভিজ্ঞতা জানান' }}</h3>
                    <p class="rv-form-sub">এই দোকান থেকে অর্ডার করেছেন, তাই আপনি রিভিউ দিতে পারবেন।</p>

                    <form method="POST" action="{{ route('user.shop.rate', $restaurant->user_name) }}">
                        @csrf

                        <div class="star-wrap">
                            <div class="star-input" role="radiogroup" aria-label="রেটিং">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input type="radio" name="rating" id="star{{ $i }}"
                                        value="{{ $i }}" @checked((int) old('rating', $myRating->rating ?? 0) === $i)>
                                    <label for="star{{ $i }}" title="{{ $i }} স্টার">
                                        <i class="fa-solid fa-star"></i>
                                    </label>
                                @endfor
                            </div>
                            <span class="star-hint" id="starHint"></span>
                        </div>
                        @error('rating')
                            <div class="rv-error">{{ $message }}</div>
                        @enderror

                        <textarea name="comment" rows="3" maxlength="500" class="rv-textarea"
                            placeholder="খাবারের মান, প্যাকিং বা পিকআপ অভিজ্ঞতা সম্পর্কে লিখুন (ঐচ্ছিক)">{{ old('comment', $myRating->comment ?? '') }}</textarea>
                        @error('comment')
                            <div class="rv-error">{{ $message }}</div>
                        @enderror

                        <div class="rv-form-actions">
                            @if ($myRating)
                                <button type="button" class="rv-delete js-review-delete">
                                    <i class="fa-regular fa-trash-can"></i> মুছুন
                                </button>
                            @endif

                            <button type="submit" class="btn-brand">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span>{{ $myRating ? 'আপডেট করুন' : 'রিভিউ দিন' }}</span>
                            </button>
                        </div>
                    </form>

                    @if ($myRating)
                        <form id="rvDeleteForm" method="POST"
                            action="{{ route('user.shop.rate.destroy', $restaurant->user_name) }}">
                            @csrf @method('DELETE')
                        </form>
                    @endif
                </div>
            @endif

            {{-- Review list --}}
            <div class="rv-list">
                @forelse ($reviews as $rv)
                    <div class="rv-item {{ $rv->user_id === auth('web')->id() ? 'is-mine' : '' }}">
                        <div class="rv-avatar">{{ mb_substr($rv->user->name ?? 'ব', 0, 1) }}</div>
                        <div class="rv-body">
                            <div class="rv-head">
                                <strong>{{ $rv->user->name ?? 'ব্যবহারকারী' }}</strong>
                                @if ($rv->user_id === auth('web')->id())
                                    <span class="rv-me">আপনার রিভিউ</span>
                                @endif
                                <time>{{ $rv->created_at->format('d M Y') }}</time>
                            </div>
                            @include('user.shop.partials.stars', ['value' => $rv->rating])
                            @if ($rv->comment)
                                <p>{!! nl2br(e($rv->comment)) !!}</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-center text-muted py-4 mb-0">এখনো কোনো রিভিউ নেই।</p>
                @endforelse
            </div>

            @if ($reviews->hasPages())
                <div class="follow-pager">
                    {{ $reviews->links('user.pagination.brand') }}
                </div>
            @endif
        </div>

        <div class="shop-tab-panel" data-panel="about">
            <div class="shop-info-card" style="margin-top:0;">
                <p>{{ $description }}</p>
            </div>
        </div>

    </div>

@endsection

@push('scripts')
    <script src="{{ asset('assets/user/js/follow.js') }}"></script>
    <script>
        $(function() {
            // Tabs
            function openTab(tab) {
                $('.shop-tabs button').removeClass('active')
                    .filter(`[data-tab="${tab}"]`).addClass('active');
                $('.shop-tab-panel').removeClass('active');
                $(`.shop-tab-panel[data-panel="${tab}"]`).addClass('active');
            }
            $('.shop-tabs button').on('click', function() {
                openTab($(this).data('tab'));
            });
            if (location.hash === '#reviews') openTab('reviews');

            // Star hint
            const hints = {
                1: 'খুব খারাপ',
                2: 'খারাপ',
                3: 'ঠিকঠাক',
                4: 'ভালো',
                5: 'চমৎকার'
            };
            const showHint = () => $('#starHint').text(hints[$('.star-input input:checked').val()] || '');
            $('.star-input input').on('change', showHint);
            showHint();

            // Review delete: SweetAlert confirm, tarpor delete form submit
            $('.js-review-delete').on('click', function() {
                const $btn = $(this);

                Swal.fire({
                    title: 'রিভিউ মুছবেন?',
                    text: 'আপনার রেটিং ও মন্তব্য স্থায়ীভাবে মুছে যাবে এবং দোকানের গড় রেটিং আপডেট হবে।',
                    icon: 'warning',
                    showCancelButton: true,
                    reverseButtons: true,
                    focusCancel: true,
                    confirmButtonText: 'হ্যাঁ, মুছুন',
                    cancelButtonText: 'বাতিল',
                    confirmButtonColor: '#a6362c'
                }).then(function(r) {
                    if (!r.isConfirmed) return;
                    $btn.prop('disabled', true);
                    document.getElementById('rvDeleteForm').submit();
                });
            });
        });
    </script>
@endpush
