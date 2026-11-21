@php
    use Carbon\Carbon;

    $photo = $f->image_src;

    // ---- discount ----
    $orig = (float) $f->original_price;
    $now = (float) $f->discounted_price;
    $pct = $f->discount_percent ?: ($orig > 0 && $now < $orig ? round((1 - $now / $orig) * 100) : 0);

    // ---- distance ----
    /*  $km = (float) $f->distance_km;
 $distanceText = $km < 1 ? round($km * 1000) . ' মি' : number_format($km, 1) . ' কিমি'; */
    $km = (float) $f->distance_km;
    $tm = max(1, (int) ceil((($km * 1.3) / 20) * 60)); // 1.3 = road factor, 20 = avg km/h
    $distanceText =
        $tm < 60 ? $tm . ' মিনিট' : intdiv($tm, 60) . ' ঘণ্টা' . ($tm % 60 ? ' ' . $tm % 60 . ' মিনিট' : '');

    // ---- pickup window ----
    $date = Carbon::parse($f->pickup_date);
    $start = Carbon::parse($f->pickup_date->format('Y-m-d') . ' ' . $f->pickup_start_time);
    $end = Carbon::parse($f->pickup_date->format('Y-m-d') . ' ' . $f->pickup_end_time);

    $bnTime = function (Carbon $t) {
        $h = (int) $t->format('G');
        $period = match (true) {
            $h >= 4 && $h < 6 => 'ভোর',
            $h >= 6 && $h < 12 => 'সকাল',
            $h >= 12 && $h < 16 => 'দুপুর',
            $h >= 16 && $h < 17 => 'বিকাল',
            $h >= 17 && $h < 20 => 'সন্ধ্যা',
            default => 'রাত',
        };
        $h12 = $h % 12 ?: 12;
        $m = (int) $t->format('i');
        return $period . ' ' . $h12 . ($m ? ':' . $t->format('i') : 'টা');
    };

    $dayPrefix = $date->isToday() ? '' : ($date->isTomorrow() ? 'কাল ' : $date->format('d/m') . ' ');

    // ---- time left until pickup ends ----
    $mins = (int) now()->diffInMinutes($end, false);
    $timeLeft =
        $mins < 60
            ? max($mins, 1) . ' মিনিট'
            : ($mins < 1440
                ? ceil($mins / 60) . ' ঘণ্টা'
                : ceil($mins / 1440) . ' দিন');

    // ---- item quantity + unit ----
    $qty = $f->item_quantity ? rtrim(rtrim(number_format((float) $f->item_quantity, 2, '.', ''), '0'), '.') : null;
    $qtyText = $qty ? $qty . ' ' . ($f->itemUnit->name ?? '') : null;

    // ---- claims ----
    $total = max((int) $f->quantity, 1);
    $left = max((int) $f->remaining_quantity, 0);
    $claimed = max($total - $left, 0);
    $fill = min(100, round(($claimed / $total) * 100));

    $money = fn($v) => '৳' . rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp

<div class="food-card">
    <a href="{{ route('user.food.show', $f->id) }}" class="food-card-hit" aria-label="{{ $f->name }} দেখুন"></a>
    <div class="food-thumb">
        <img src="{{ $photo }}" class="{{ empty($f->image_url) ? 'food-placeholder' : '' }}" alt="{{ $f->name }}" loading="lazy">
        @if ($pct > 0)
            <span class="badge-discount">{{ $pct }}% ছাড়</span>
        @endif
        <span class="badge-time"><i class="fa-regular fa-clock"></i> {{ $timeLeft }}</span>
        <span class="badge-distance"><i class="fa-solid fa-location-dot"></i> {{ $distanceText }}</span>
    </div>
    <div class="food-body">
        <a href="{{ route('user.shop.show', $f->restaurant->user_name) }}" class="shop-line-link"><span
                class="shop-line"><i class="fa-solid fa-shop"></i> {{ $f->restaurant->name }}</span></a>
        <h3>{{ $f->name }}</h3>
        <div class="pickup-pill"><i class="fa-regular fa-clock"></i>
            সংগ্রহ: {{ $dayPrefix }}{{ $bnTime($start) }} – {{ $bnTime($end) }}</div>
        <div class="food-meta-row">
            @if ($qtyText)
                <span class="qty-chip"><i class="fa-solid fa-bag-shopping"></i> {{ trim($qtyText) }}</span>
            @endif
            <div class="price-box">
                @if ($orig > $now)
                    <span class="price-old">{{ $money($orig) }}</span>
                @endif
                <span class="price-now">{{ $money($now) }}</span>
            </div>
        </div>
        <div class="claim-progress">
            <div class="track">
                <div class="fill" style="width:{{ $fill }}%"></div>
            </div>
            <div class="claim-labels">
                <span><strong>{{ $claimed }}টি</strong> বুক হয়েছে</span>
                <span>{{ $left }}টি বাকি</span>
            </div>
        </div>
    </div>
</div>
