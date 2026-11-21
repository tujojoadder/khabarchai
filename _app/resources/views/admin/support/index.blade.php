@extends('admin.layouts.app')
@section('title','সাপোর্ট')
@section('page_title','সাপোর্ট')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/support.css') }}?v=20261030-simple">@endpush
@section('content')
<div class="kc-support">
    <header class="support-header"><div><p class="support-eyebrow">KHABARCHAI · SUPPORT</p><h2>প্রতিটি অনুরোধ, এক জায়গায়</h2><p>সমস্যা খুঁজুন, কথোপকথনে উত্তর দিন ও সমাধানের অবস্থা রাখুন।</p></div></header>
    @include('shared.support-stats',['supportRoute'=>'admin.support'])
    @include('shared.support-filters',['supportRoute'=>'admin.support','role'=>'admin'])
    @include('shared.support-tickets',['supportRoute'=>'admin.support','role'=>'admin'])
</div>
@endsection
