<nav class="support-stats" aria-label="সাপোর্টের অবস্থা">
    @foreach([''=>'সব অনুরোধ'] + \App\Models\SupportRequest::STATUS_LABELS as $key=>$label)
    <a class="support-stat {{ ($filters['status'] ?? '') === $key ? 'active' : '' }}" @if(($filters['status'] ?? '') === $key) aria-current="page" @endif href="{{ route($supportRoute,array_merge($filters,['status'=>$key])) }}"><span>{{ $label }}</span><strong>{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</strong></a>
    @endforeach
</nav>
