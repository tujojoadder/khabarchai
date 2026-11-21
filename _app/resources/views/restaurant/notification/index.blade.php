@extends('restaurant.layouts.app')
@section('title','নোটিফিকেশন')
@section('topbar')<div><h5>নোটিফিকেশন</h5><div class="sub">অর্ডার ও আপনার account-এর বার্তা</div></div>@endsection
@section('mobile_brand')<div class="brand">নোটিফিকেশন<small>নতুন বার্তা</small></div>@endsection
@section('content')
<div class="rest-card"><h3>নোটিফিকেশন</h3>
@if(session('success'))<p class="text-success">{{ session('success') }}</p>@endif
<form method="POST" action="{{ route('restaurant.notifications.read') }}">@csrf<button class="btn btn-rest-outline">সব পঠিত করুন</button></form>
@forelse($notifications as $n)<article class="border-bottom py-3"><strong>{{ $n->read_at ? '' : '● ' }}{{ $n->title }}</strong><p>{{ $n->message }}</p><small>{{ $n->created_at }}</small>@if($n->action_path && $n->action_path !== "/restaurant/notification")<a class="d-block mt-2" href="{{ url($n->action_path) }}">বিস্তারিত দেখুন →</a>@endif</article>@empty<p>এখনও নোটিফিকেশন নেই।</p>@endforelse
{{ $notifications->links() }}</div>
<div class="rest-card"><h4>অ্যাপের ভেতরের নোটিফিকেশন</h4><form method="POST" action="{{ route('restaurant.notifications.preferences') }}">@csrf
@foreach(['new_order'=>'নতুন paid অর্ডার','payout_update'=>'পেআউট','listing_alert'=>'লিস্টিংয়ের অবস্থা'] as $key=>$label)<label class="d-block"><input type="checkbox" name="preferences[{{ $key }}]" value="1" @checked($shop->notification_preferences[$key] ?? true)> {{ $label }}</label>@endforeach
<button class="btn btn-rest-primary mt-3">সংরক্ষণ করুন</button></form></div>
@endsection


