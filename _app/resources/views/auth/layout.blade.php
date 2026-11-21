<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#a6362c">
    <title>@yield('title', 'লগইন') — KhabarChai</title>
    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
</head>
<body>
    <div class="auth-shell">
        <a class="auth-brand" href="{{ route('public.home') }}" aria-label="KhabarChai হোম">
            <img src="{{ asset('assets/images/home-logo-v2.png') }}" width="948" height="280" alt="KhabarChai">
        </a>
        <main class="auth-card">
            <span class="auth-role">{{ ['user' => 'কাস্টমার', 'restaurant' => 'রেস্টুরেন্ট পার্টনার', 'admin' => 'অ্যাডমিন'][$role] }}</span>
            @if (session('status'))
                <div class="auth-alert" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any() || $errors->getBag('login')->any())
                <div class="auth-alert auth-alert-error" role="alert">{{ $errors->first() ?: $errors->getBag('login')->first() }}</div>
            @endif
            @yield('content')
        </main>
        <a class="auth-home" href="{{ route('public.home') }}">← মূল সাইটে ফিরে যান</a>
        
    </div>
    <script src="{{ asset('assets/js/auth.js') }}" defer></script>
</body>
</html>
