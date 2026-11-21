@extends('user.layouts.app')

@section('title', 'দোকান পাওয়া যাচ্ছে না — KhabarChai')

@section('content')
    <div class="mobile-page-topbar">
        <a href="{{ route('user.home') }}" class="icon-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>দোকান</h1>
    </div>

    <div class="container-app mx-auto px-3 px-lg-4 py-5">
        <div class="text-center mx-auto" style="max-width:420px;">
            <div class="mx-auto mb-3 d-grid"
                style="width:84px;height:84px;border-radius:50%;place-items:center;
                background:var(--color-primary-tint);color:var(--color-primary);font-size:2rem;">
                <i class="fa-solid fa-store-slash"></i>
            </div>

            <h1 style="font-size:1.4rem;" class="mb-2">দোকানটি এখন পাওয়া যাচ্ছে না</h1>
            <p class="mb-4" style="color:var(--color-text-muted);font-size:.92rem;line-height:1.7;">
                দোকানটি সাময়িকভাবে বন্ধ থাকতে পারে, অথবা লিংকটি ঠিক নেই।
            </p>

            <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
                <a href="{{ route('user.home') }}" class="btn-brand">
                    <i class="fa-solid fa-house me-1"></i> হোমে ফিরে যান
                </a>
                <a href="{{ route('user.orders') }}" class="btn-ghost-brand">
                    <i class="fa-solid fa-bag-shopping me-1"></i> আমার অর্ডার
                </a>
            </div>
        </div>
    </div>
@endsection
