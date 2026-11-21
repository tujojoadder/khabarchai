<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seo['robots'] = $seo['robots'] ?? 'index, follow, max-image-preview:large';
    @endphp
    @include('shared.seo')
    <meta name="theme-color" content="#e95b20">
    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/user/css/public-catalog.css') }}">
    @if(request()->routeIs('public.home'))
    <script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@graph'=>[
        ['@type'=>'Organization','@id'=>\App\Support\Seo::url().'#organization','name'=>'KhabarChai','url'=>\App\Support\Seo::url()],
        ['@type'=>'WebSite','@id'=>\App\Support\Seo::url().'#website','name'=>'KhabarChai','alternateName'=>['খাবার চাই','Khabar Chai'],'url'=>\App\Support\Seo::url(),'inLanguage'=>'bn-BD','publisher'=>['@id'=>\App\Support\Seo::url().'#organization']]
    ]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
    @endif
    @stack('schema')
</head>
<body class="catalog-body">
<a href="#main" class="catalog-skip">মূল বিষয়বস্তুতে যান</a>
<header class="catalog-header"><a class="catalog-brand" href="{{ route('public.home') }}" aria-label="KhabarChai হোম"><img src="{{ asset('assets/images/home-logo-v2.png') }}" alt="KhabarChai" width="948" height="280"></a><nav aria-label="প্রধান নেভিগেশন"><a href="#our-purpose">আমাদের ভাবনা</a><a href="#how-it-works">যেভাবে কাজ করে</a><a href="#questions">সাধারণ প্রশ্ন</a><a class="catalog-button" href="{{ route('user.home') }}">খাবার খুঁজুন</a></nav></header>
<main id="main" class="catalog-main">@yield('content')</main>
<footer class="catalog-footer"><img src="{{ asset('assets/images/home-logo-v2.png') }}" alt="KhabarChai" width="180" height="53"><a href="{{ route('public.home') }}">KhabarChai.com</a><p>সাশ্রয়ে খাবার সংগ্রহ করুন, খাবারের অপচয় কমাতে অংশ নিন।</p><a href="{{ route('user.home') }}">খাবার খুঁজুন</a> · <a href="#questions">সাধারণ প্রশ্ন</a></footer>
</body></html>
