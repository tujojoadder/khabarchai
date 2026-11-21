@extends($role.'.layouts.app')
@section('title', 'সাপোর্ট #'.$ticket->id)
@section('page_title', 'সাপোর্ট')
@section('topbar')<div><h5>সাপোর্ট</h5><div class="sub">অনুরোধ #{{ $ticket->id }}</div></div>@endsection
@section('mobile_brand')<div class="brand">সাপোর্ট<small>অনুরোধ #{{ $ticket->id }}</small></div>@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/support.css') }}?v=20261030-form-first">@endpush
@section('content')
@php
    $category = \App\Http\Controllers\Restaurant\SupportController::CATEGORIES[$ticket->category] ?? $ticket->category;
    $canReply = $role !== 'admin' || auth('admin')->user()->canAccess('support.reply');
@endphp
<div class="kc-support support-simple">
    <a class="support-back {{ $role === 'restaurant' ? 'support-back-button' : '' }}" href="{{ route($role === 'admin' ? 'admin.support' : 'restaurant.support.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>সব অনুরোধে ফিরুন</span></a>
    <header class="support-header"><div><h2>#{{ $ticket->id }} · {{ $category }}</h2></div><div class="support-actions"><span class="support-badge {{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>@if($ticket->is_urgent)<span class="support-badge urgent"><i class="fa-solid fa-bolt" aria-hidden="true"></i> জরুরি</span>@endif</div></header>
    <div class="support-thread-grid support-thread-simple">
        <div>
            <section class="support-card"><div class="support-card-head"><h3>মূল অনুরোধ</h3><span class="support-muted small">#{{ $ticket->id }}</span></div><div class="support-card-body"><p class="support-original">{{ $ticket->message }}</p>
                @if($ticket->image)<a class="support-attachment" href="{{ route('support.image',$ticket) }}" target="_blank" rel="noopener"><img src="{{ route('support.image',$ticket) }}" alt="অনুরোধের স্ক্রিনশট" loading="lazy"><span>সংযুক্ত স্ক্রিনশট<small>বড় করে দেখতে খুলুন ↗</small></span></a>@endif
            </div></section>
            <section class="support-card" aria-labelledby="conversation-heading"><div class="support-card-head"><h3 id="conversation-heading">কথোপকথন</h3><span class="support-muted small">{{ $messages->total() }}টি উত্তর</span></div><div class="support-history">
                @if($messages->hasPages())<p class="support-conversation-note">পুরোনো উত্তর দেখতে পৃষ্ঠা বদলান।</p>@endif
                @forelse($messages->getCollection()->reverse() as $entry)
                <article class="support-message {{ $entry->sender_type === $role ? 'mine' : '' }}"><div class="support-message-head"><strong>{{ $entry->sender_type === 'admin' ? 'KhabarChai সাপোর্ট' : 'রেস্টুরেন্ট' }}</strong><time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->format('d M Y, h:i A') }}</time></div><p>{{ $entry->message }}</p></article>
                @empty<div class="support-empty"><i class="fa-regular fa-comments" aria-hidden="true"></i><h3>এখনও কোনো উত্তর নেই</h3><p>উত্তর এলে এখানেই দেখতে পাবেন।</p></div>@endforelse
            </div>@if($messages->hasPages())<div class="support-pagination">{{ $messages->links() }}</div>@endif</section>
            @if($canReply)
            <section class="support-card support-compose"><div class="support-card-head"><h3>উত্তর লিখুন</h3></div><div class="support-card-body">
                <form method="POST" action="{{ route($role === 'admin' ? 'admin.support.update' : 'restaurant.support.reply',$ticket) }}">
                    @csrf @if($role === 'admin') @method('PUT') @endif
                    <label for="reply">আপনার বার্তা</label><textarea id="reply" class="form-control @error($role === 'admin' ? 'admin_reply' : 'message') is-invalid @enderror" name="{{ $role === 'admin' ? 'admin_reply' : 'message' }}" rows="4" minlength="2" maxlength="2000" placeholder="উত্তর বা সমস্যার নতুন তথ্য লিখুন…" required>{{ old($role === 'admin' ? 'admin_reply' : 'message') }}</textarea>
                    @error($role === 'admin' ? 'admin_reply' : 'message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <p class="support-help">সর্বোচ্চ ২০০০ অক্ষর।</p>
                    @if($role === 'restaurant' && $ticket->status === 'resolved')<p class="support-help">উত্তর পাঠালে সমাধান হওয়া অনুরোধটি আবার খোলা হবে।</p>@endif
                    <div class="support-compose-footer">@if($role === 'admin')<div><label for="ticket-status">অনুরোধের অবস্থা</label><select id="ticket-status" name="status" class="form-select">@foreach(\App\Models\SupportRequest::STATUS_LABELS as $key=>$label)<option value="{{ $key }}" @selected(old('status',$ticket->status) === $key)>{{ $label }}</option>@endforeach</select>@error('status')<p class="text-danger small">{{ $message }}</p>@enderror</div>@else<span class="support-muted small">এই কথোপকথনেই উত্তর সংরক্ষিত হবে।</span>@endif<button type="submit" class="support-button"><i class="fa-regular fa-paper-plane" aria-hidden="true"></i> উত্তর পাঠান</button></div>
                </form>
            </div></section>
            @else<div class="support-card support-readonly"><i class="fa-solid fa-lock" aria-hidden="true"></i> এই কথোপকথন পড়ার অনুমতি আছে। উত্তর দেওয়ার জন্য আলাদা অনুমতি প্রয়োজন।</div>@endif
        </div>
        <details class="support-card support-thread-details"><summary>অনুরোধের তথ্য</summary><div class="support-card-body"><dl class="support-detail-list">
            @if($role === 'admin')<div><dt>রেস্টুরেন্ট</dt><dd>{{ $ticket->user_type === 'restaurant' ? ($ticket->restaurant?->name ?? 'মুছে ফেলা রেস্টুরেন্ট') : $ticket->user_type }}</dd></div>@endif
            <div><dt>টিকিট নম্বর</dt><dd>#{{ $ticket->id }}</dd></div><div><dt>তৈরি হয়েছে</dt><dd>{{ $ticket->created_at?->format('d M Y, h:i A') }}</dd></div><div><dt>সর্বশেষ আপডেট</dt><dd>{{ $ticket->updated_at?->format('d M Y, h:i A') }}</dd></div>
            @if($ticket->order_ref)<div><dt>অর্ডার / পিকআপ কোড</dt><dd>{{ $ticket->order_ref }}</dd></div>@endif
            @if($ticket->order_id)<div><dt>অর্ডার নম্বর</dt><dd>#{{ $ticket->order_id }}</dd></div>@endif
        </dl></div></details>
    </div>
</div>
@endsection
@section('fab')@endsection
