@extends('admin.layouts.app')
@section('title', 'পেমেন্ট সেটিংস')
@section('page_title', 'পেমেন্ট সেটিংস')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/overview.css') }}">
@endpush
@section('content')
    <section class="overview-hero">
        <div><span class="overview-eyebrow">KHABARCHAI · PAYMENT RULES</span>
            <h2>অগ্রিম ও কোম্পানির অংশ</h2>
            <p>পরিবর্তন শুধু নতুন অর্ডারে কার্যকর হবে। পুরোনো অর্ডার ও পেআউটের সংরক্ষিত হিসাব বদলাবে না।</p>
        </div>
    </section>
    <div class="overview-panel">
        <form method="POST" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')<fieldset
                @disabled(!auth('admin')->user()->canAccess('settings.update'))>
                <div class="row g-4">
                    <div class="col-md-6"><label class="form-label" for="advance-percent">কাস্টমার অনলাইনে কত শতাংশ
                            দেবেন?</label><input id="advance-percent" class="form-control" type="number"
                            name="advance_percent" min="10" max="100" step="1" required
                            value="{{ old('advance_percent', \App\Models\SiteSetting::advancePercent()) }}">
                        <p class="overview-note mt-2">খাবারের মোট মূল্যের ১০–১০০%; বাকি অংশ পিকআপের সময় দোকানে।</p>
                    </div>
                    <div class="col-md-6"><label class="form-label" for="commission-percent">কোম্পানির কমিশন
                            (%)</label><input id="commission-percent" class="form-control" type="number"
                            name="commission_percent" min="0" max="100" step="0.01" required
                            value="{{ old('commission_percent', \App\Models\SiteSetting::commissionPercent()) }}">
                        <p class="overview-note mt-2">খাবারের মোট মূল্যের ওপর; অগ্রিমের শতাংশের বেশি নয়। Gateway charge এই
                            অংশের ভেতরেই।</p>
                    </div>
                    <div class="col-md-6"><label class="form-label" for="minimum-payout">ন্যূনতম সাপ্তাহিক পেআউট
                            (৳)</label><input id="minimum-payout" class="form-control" type="number"
                            name="minimum_payout_amount" min="0" max="1000000" step="0.01" required
                            value="{{ old('minimum_payout_amount', \App\Services\PayoutService::minimumPayout()) }}">
                        <p class="overview-note mt-2">সীমার নিচে থাকলে পরের সপ্তাহে যোগ হবে।</p>
                    </div>
                    <div class="col-md-6"><label class="form-label" for="minimum-online-payment">ন্যূনতম অনলাইন পেমেন্ট ও
                            ন্যূনতম অর্ডার (৳)</label><input id="minimum-online-payment" class="form-control" type="number"
                            name="minimum_online_payment" min="10" max="500000" step="1" required
                            value="{{ old('minimum_online_payment', \App\Models\SiteSetting::minimumOnlinePayment()) }}">
                        <p class="overview-note mt-2">এটাই ন্যূনতম অর্ডারের পরিমাণ: অর্ডারের মোট মূল্য এর কম হলে অর্ডার হবে
                            না। অগ্রিমের শতাংশ এর চেয়ে কম হলে কাস্টমারকে এই পরিমাণই অনলাইনে দিতে হবে। পূর্ণ টাকায় দিন;
                            কাস্টমারের অনলাইন পেমেন্টও সবসময় পূর্ণ টাকায় (উপরের দিকে রাউন্ড) হবে। সর্বনিম্ন ৳১০ (পেমেন্ট
                            গেটওয়ের সীমা)।</p>
                    </div>
                </div>
                @if (auth('admin')->user()->canAccess('settings.update'))
                    <button class="btn btn-primary mt-3">সেটিংস সংরক্ষণ করুন</button>
                @endif
            </fieldset>
        </form>
    </div>
    @php
        $advance = \App\Support\Money::percentage(1000, \App\Models\SiteSetting::advancePercent());
        $commission = \App\Support\Money::percentage(1000, \App\Models\SiteSetting::commissionPercent());
    @endphp
    <div class="overview-panel">
        <h3 class="h5">সংরক্ষিত সেটিংস অনুযায়ী ৳ ১,০০০ অর্ডারের উদাহরণ</h3>
        <div class="overview-balance">
            <p><span>কাস্টমার অনলাইনে দেবেন</span><b>৳ {{ number_format($advance, 2) }}</b></p>
            <p><span>পিকআপে দোকানে দেবেন</span><b>৳ {{ number_format(1000 - $advance, 2) }}</b></p>
            <p><span>কোম্পানির কমিশন</span><b>৳ {{ number_format($commission, 2) }}</b></p>
            <p><span>প্ল্যাটফর্ম থেকে রেস্টুরেন্টের পাওনা</span><b>৳ {{ number_format($advance - $commission, 2) }}</b></p>
        </div>
        <p class="overview-note mt-3">কোম্পানির অবশিষ্ট = কমিশন − gateway-এর প্রকৃত charge। কাস্টমার বা রেস্টুরেন্টের কাছ
            থেকে অতিরিক্ত gateway charge কাটা হয় না। Charge আগে জানা না থাকলে রিপোর্টে অজানা দেখাবে। কাস্টমার না এলে শুধু
            অগ্রিম থেকে সংরক্ষিত কমিশন বাদ দিয়ে রেস্টুরেন্টের পাওনা হবে; পিকআপের নগদ অংশ থাকবে না।</p>
        <p class="overview-note">সাপ্তাহিক পেআউট শুক্রবার রাত ১টায় তৈরি হয়। ব্যাংক/ওয়ালেটে টাকা পাঠিয়ে অ্যাডমিন রেফারেন্সসহ
            পরিশোধ রেকর্ড করবেন।</p>
    </div>
@endsection
