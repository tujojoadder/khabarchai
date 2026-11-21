<div class="overview-grid">
@foreach($metrics as $label => $value)
@php($isCount = str_contains($label, 'সংখ্যা') || $label === 'মোট পরিশোধিত অর্ডার')
<div class="overview-card {{ $isCount ? '' : 'money' }}"><small>{{ $label }}</small><strong>{{ $isCount ? '' : '৳ ' }}{{ number_format((float) $value, $isCount ? 0 : 2) }}</strong></div>
@endforeach
</div>