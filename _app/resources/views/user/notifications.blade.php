@extends('user.layouts.app')
@section('title','নোটিফিকেশন')
@section('content')
<div class="container py-4"><h2>নোটিফিকেশন</h2>@if(session('success'))<p>{{ session('success') }}</p>@endif

<form method="POST" action="{{ route('user.notifications.read') }}">@csrf<button class="btn btn-primary">সব পঠিত করুন</button></form>
@forelse($notifications as $n)<article class="border-bottom py-3"><strong>{{ $n->read_at ? '' : '● ' }}{{ $n->title }}</strong><p>{{ $n->message }}</p><small>{{ $n->created_at }}</small>@if($n->action_path && $n->action_path !== "/user/notifications")<a class="d-block mt-2" href="{{ url($n->action_path) }}">বিস্তারিত দেখুন →</a>@endif</article>@empty<p>কোনো নোটিফিকেশন নেই।</p>@endforelse
{{ $notifications->links('pagination::simple-bootstrap-5') }}</div>
@endsection


