@extends('restaurant.layouts.app')
@section('title','সাধারণ প্রশ্ন')
@section('topbar')<div><h5>সাধারণ প্রশ্ন</h5><div class="sub">প্রয়োজনীয় তথ্য ও উত্তর</div></div>@endsection
@section('mobile_brand')<div class="brand">সাধারণ প্রশ্ন<small>FAQ</small></div>@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/support.css') }}?v=20261030-simple">@endpush
@section('content')
<div class="kc-support support-simple">
    <header class="support-header"><div><h2>সাধারণ প্রশ্ন ও উত্তর</h2><p>পেআউট, অর্ডার ও অ্যাকাউন্ট সম্পর্কে জানুন।</p></div></header>
    <section class="support-card">@include('restaurant.support.faq')</section>
    <div class="support-card support-card-body"><h3 class="h6">আপনার উত্তর খুঁজে পাননি?</h3><a class="support-button" href="{{ route('restaurant.support.index') }}">সাপোর্টে যোগাযোগ করুন →</a></div>
</div>
@endsection
@section('fab')@endsection
