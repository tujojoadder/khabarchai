@php $on = (int) round($value); @endphp
<span class="rv-stars" aria-label="{{ $value }} / 5">
    @for ($i = 1; $i <= 5; $i++)
        <i class="fa-solid fa-star {{ $i <= $on ? 'on' : '' }}"></i>
    @endfor
</span>
