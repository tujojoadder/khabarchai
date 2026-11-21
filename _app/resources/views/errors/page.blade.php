@php($errorPage = \App\Support\ErrorPage::context(request(), $status))
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $errorPage['role'] === 'restaurant' ? '#1d7552' : '#a6362c' }}">
    <title>{{ $status }} · {{ $errorPage['title'] }} — KhabarChai</title>
    <link rel="icon" href="{{ $errorPage['base'] }}/assets/images/favicon-v2.png">
    <link rel="stylesheet" href="{{ $errorPage['base'] }}/assets/css/errors.css">
</head>
<body class="error-theme-{{ $errorPage['role'] }} error-kind-{{ $errorPage['kind'] }}">
<header class="error-header">
    <a class="error-brand" href="{{ $errorPage['home'] }}" aria-label="KhabarChai হোম"><img src="{{ $errorPage['base'] }}/assets/images/home-logo-v2.png" alt="KhabarChai" width="210" height="62"></a>
    <nav aria-label="প্রধান নেভিগেশন">
        @foreach($errorPage['links'] as [$label, $url])<a href="{{ $url }}">{{ $label }}</a>@endforeach
        @unless($errorPage['authenticated'])<a class="error-login" href="{{ $errorPage['login'] }}">লগইন করুন</a>@endunless
    </nav>
</header>
<main class="error-main" id="main">
    <article class="error-card" data-error-status="{{ $status }}" data-authenticated="{{ $errorPage['authenticated'] ? 'yes' : 'no' }}">
        <div class="error-art" aria-hidden="true"><span class="error-orbit"></span><span class="error-number">{{ $status }}</span><span class="error-symbol"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $errorPage['icon'] }}"/></svg></span></div>
        <div class="error-copy">
            <p class="error-eyebrow">KHABARCHAI <span>· {{ $errorPage['label'] }}</span></p>
            <h1>{{ $errorPage['title'] }}</h1>
            <p class="error-message">{{ $errorPage['message'] }}</p>
            <div class="error-actions">
                <a class="error-primary" href="{{ $errorPage['home'] }}">{{ $errorPage['authenticated'] ? 'নিজের প্যানেলে ফিরুন' : 'মূল পাতায় ফিরুন' }} <span aria-hidden="true">→</span></a>
                @if(!$errorPage['authenticated'] || $status === 419)<a class="error-secondary" href="{{ $errorPage['login'] }}">{{ $status === 419 ? 'আবার লগইন করুন' : 'অ্যাকাউন্টে প্রবেশ করুন' }}</a>@endif
            </div>
            <p class="error-help">@if($errorPage['authenticated'])সঠিক প্যানেলে থেকেই প্রয়োজনীয় কাজগুলো আবার করতে পারবেন।@elseআপনার ব্যক্তিগত তথ্য দেখতে সঠিক অ্যাকাউন্টে লগইন করুন।@endif</p>
        </div>
    </article>
</main>
<footer class="error-footer"><a href="{{ $errorPage['home'] }}">KhabarChai</a><span>ভালো খাবার, সহজ অভিজ্ঞতা</span></footer>
</body>
</html>
