@extends('admin.layouts.app')
@section('title', 'ড্যাশবোর্ড')
@section('page_title', 'ড্যাশবোর্ড')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/admin/css/overview.css') }}">@endpush
@section('content')
<section class="overview-hero"><div><span class="overview-eyebrow">KHABARCHAI · OVERVIEW</span><h2>পুরো ব্যবসার হিসাব, এক জায়গায়</h2><p>অর্ডার, রেস্টুরেন্ট, কাস্টমার ও টাকার বর্তমান অবস্থা। {{ now()->format('d M Y, h:i A') }}</p></div><a class="btn" href="{{ route('admin.reports') }}">বিস্তারিত রিপোর্ট →</a></section>
@php
$cards = [
 ['মোট কাস্টমার','users_total','admin.customers'],['সক্রিয় কাস্টমার','users_active','admin.customers'],['ব্লক করা কাস্টমার','users_blocked','admin.customers'],
 ['অনুমোদিত রেস্টুরেন্ট','shops_active','admin.restaurants'],['অনুমোদন বাকি','shops_pending','admin.restaurants'],['ব্লক করা রেস্টুরেন্ট','shops_blocked','admin.restaurants'],
 ['প্রকাশিত খাবার','listings_count','admin.food-listings'],['চালু লিস্টিং','active_listings_count','admin.food-listings'],['বিক্রি শেষ','sold_out_listings_count','admin.food-listings'],['মেয়াদ শেষ','expired_listings_count','admin.food-listings'],
 ['পিকআপ বাকি','ongoing_count','admin.orders'],['পিকআপ সম্পন্ন','collected_count','admin.orders'],['পিকআপে আসেননি','no_show_count','admin.orders'],['রিফান্ড বাকি অর্ডার','refund_count','admin.orders'],['রিফান্ড সম্পন্ন অর্ডার','refunded_count','admin.orders'],['পেআউট বাকি রেকর্ড','payout_pending_count','admin.payouts']
];
@endphp
<h3 class="overview-section">অপারেশন সারাংশ</h3><div class="overview-grid">@foreach($cards as [$label,$key,$route])<a class="overview-card" href="{{ route($route) }}"><small>{{ $label }} ↗</small><strong>{{ number_format($stats->$key ?? 0) }}</strong></a>@endforeach</div>
<h3 class="overview-section">সাপোর্ট</h3><div class="overview-grid">@foreach(\App\Models\SupportRequest::STATUS_LABELS as $key=>$label)<a class="overview-card accent" href="{{ route('admin.support',['status'=>$key]) }}"><small>{{ $label }} ↗</small><strong>{{ number_format($supportCounts[$key] ?? 0) }}</strong></a>@endforeach<a class="overview-card" href="{{ route('admin.settings') }}"><small>পেমেন্ট সেটিংস ↗</small><strong>{{ \App\Models\SiteSetting::advancePercent() }}% / {{ \App\Models\SiteSetting::commissionPercent() }}%</strong><small>অগ্রিম / কোম্পানির অংশ</small></a></div>
<h3 class="overview-section">টাকার সারাংশ · সব সময়ের</h3><p class="overview-note">কোম্পানির কমিশনের ভেতর থেকে gateway charge কাটা হয়। অজানা charge থাকলে লাভের হিসাব অসম্পূর্ণ; এটি ব্যাংকের settlement balance নয়।</p>
@include('admin.partials.financial-cards')
<div class="overview-panel"><h3 class="overview-section mt-0">গত ৭ দিনের পিকআপ অনুযায়ী</h3><div class="table-responsive"><table class="table overview-table"><thead><tr><th>তারিখ</th><th>পরিশোধিত অর্ডার</th><th class="amount">খাবার সংগৃহীত</th><th class="amount">কমিশন</th></tr></thead><tbody>@forelse($daily as $day)<tr><td>{{ $day->day }}</td><td>{{ $day->orders_count }}</td><td class="amount">৳ {{ number_format($day->sales,2) }}</td><td class="amount">৳ {{ number_format($day->commission,2) }}</td></tr>@empty<tr><td colspan="4">এই সময়ে কোনো অর্ডার নেই।</td></tr>@endforelse</tbody></table></div></div>
@endsection