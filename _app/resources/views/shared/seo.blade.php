@php
    $meta = $seo ?? [];
    $metaTitle = $meta['title'] ?? trim($__env->yieldContent('title', 'KhabarChai — খাবার চাই'));
    $metaDescription = $meta['description'] ?? config('seo.description');
    $metaCanonical = $meta['canonical'] ?? \App\Support\Seo::url(request()->path());
    $metaImage = $meta['image'] ?? \App\Support\Seo::url('assets/images/cover.png');
    if (!\Illuminate\Support\Str::startsWith($metaImage, ['https://','http://'])) $metaImage = \App\Support\Seo::url($metaImage);
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<meta name="robots" content="{{ $meta['robots'] ?? 'noindex, follow' }}">
<link rel="canonical" href="{{ $metaCanonical }}">
<meta property="og:locale" content="bn_BD">
<meta property="og:type" content="website">
<meta property="og:site_name" content="KhabarChai">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ $metaCanonical }}">
<meta property="og:image" content="{{ $metaImage }}">
<meta property="og:image:alt" content="{{ $metaTitle }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">
@if(config('seo.google_verification'))<meta name="google-site-verification" content="{{ config('seo.google_verification') }}">@endif
