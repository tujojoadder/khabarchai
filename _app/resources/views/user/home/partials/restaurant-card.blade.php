@php
    $photo = \App\Models\FoodListing::resolveResturantCoverImageUrl($r->cover_url ?: $r->logo_url);

    /* $km = (float) $r->distance_km;
 $distanceText = $km < 1 ? round($km * 1000) . ' মি দূরে' : number_format($km, 1) . ' কিমি দূরে'; */
    $km = (float) $r->distance_km;
    $tm = max(1, (int) ceil((($km * 1.3) / 20) * 60)); // 1.3 = road factor, 20 = avg km/h
    $distanceText =
        ($tm < 60 ? $tm . ' মিনিট' : intdiv($tm, 60) . ' ঘণ্টা' . ($tm % 60 ? ' ' . $tm % 60 . ' মিনিট' : '')) .
        ' দূরে';
@endphp

<a href="{{ route('user.shop.show', $r->user_name) }}" class="shop-card-pro">
    <div class="shop-card-photo">
        <img src="{{ $photo }}" alt="{{ $r->name }}" loading="lazy">


        {{-- rating column thakle-i dekhabe --}}
        @if (!is_null($r->rating ?? null))
            <span class="shop-rating-badge">
                <i class="fa-solid fa-star"></i> {{ number_format($r->rating, 1) }}
            </span>
        @endif
    </div>
    <div class="shop-card-info">
        <h4>
            {{ $r->name }}
            @if ($r->status === 'approved')
                <i class="fa-solid fa-circle-check verified-tick" title="যাচাইকৃত"></i>
            @endif
        </h4>
        @if($r->opening_hours)<div class="shop-card-meta"><i class="fa-regular fa-clock"></i> {{ $r->opening_hours }}</div>@endif
        <div class="shop-card-meta">
            <i class="fa-solid fa-location-dot"></i> {{ $distanceText }}
        </div>
    </div>
</a>
