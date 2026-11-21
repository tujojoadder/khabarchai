<section class="support-card" aria-labelledby="support-results-heading">
    <div class="support-card-head"><h3 id="support-results-heading">{{ $role === 'admin' ? 'সাপোর্ট ইনবক্স' : 'আপনার অনুরোধ' }}</h3><span class="support-muted small">পাওয়া গেছে {{ $tickets->total() }}টি</span></div>
    @forelse($tickets as $t)
    <article class="support-ticket"><div>
        <div class="support-ticket-title"><h3>#{{ $t->id }} · {{ $categories[$t->category] ?? $t->category }}</h3>@if($t->is_urgent)<span class="support-badge urgent"><i class="fa-solid fa-bolt" aria-hidden="true"></i> জরুরি</span>@endif</div>
        @if($role === 'admin')<div class="support-muted small">{{ $t->user_type === 'restaurant' ? ($t->restaurant?->name ?? 'মুছে ফেলা রেস্টুরেন্ট') : $t->user_type }}</div>@endif
        <p class="support-ticket-preview">{{ \Illuminate\Support\Str::limit($t->message,170) }}</p>
        <div class="support-ticket-meta"><span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $t->updated_at?->format('d M Y, h:i A') }}</span>@if($t->order_ref)<span>কোড: {{ $t->order_ref }}</span>@endif<span>{{ $t->messages_count }}টি উত্তর</span>@if($t->image)<span><i class="fa-solid fa-paperclip" aria-hidden="true"></i> সংযুক্তি</span>@endif</div>
    </div><div class="support-ticket-end"><span class="support-badge {{ $t->status }}">{{ $t->statusLabel() }}</span><a class="support-link" aria-label="অনুরোধ #{{ $t->id }}-এর কথোপকথন দেখুন" href="{{ route($role === 'admin' ? 'admin.support.show' : 'restaurant.support.show',$t) }}">কথোপকথন দেখুন →</a></div></article>
    @empty
    <div class="support-empty"><i class="fa-regular fa-comments" aria-hidden="true"></i><h3>কোনো অনুরোধ পাওয়া যায়নি</h3><p>অন্য ফিল্টার দিয়ে খুঁজুন অথবা সব অনুরোধ দেখুন।</p><a class="support-button secondary" href="{{ route($supportRoute) }}">সব অনুরোধ দেখুন</a></div>
    @endforelse
    @if($tickets->hasPages())<div class="support-pagination">{{ $tickets->links() }}</div>@endif
</section>
