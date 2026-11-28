<!doctype html>
<html lang="bn">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/app-icon-v2-192.png') }}">
    @php
        $seo = [
            'title' => trim($__env->yieldContent('title')),
            'description' => trim($__env->yieldContent('desc')),
            'canonical' => \App\Support\Seo::route(request()->route()->getName()),
            'robots' => 'index, follow, max-image-preview:large',
        ];
        $policyTabs = [
            'policy.terms' => 'Terms & Conditions',
            'policy.refund' => 'Return & Refund Policy',
            'policy.privacy' => 'Privacy Policy',
            'policy.delivery' => 'Delivery Policy',
        ];
        $currentPolicy = request()->route()->getName();
    @endphp
    @include('shared.seo')
    <meta name="theme-color" content="#e95b20">
    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap"
        media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap">
    </noscript>
    <style>
        @font-face {
            font-family: Bangla;
            src: url("{{ asset('assets/user/fonts/SolaimanLipi.ttf') }}");
            font-display: swap
        }
    </style>
    <link rel="stylesheet" href="{{ asset('assets/user/css/policy.css') }}">
</head>

<body><a class="skip" href="#main">মূল বিষয়বস্তুতে যান</a>
    <header class="site-header">
        <div class="wrap">
            <div class="header">
                <a href="{{ route('public.home') }}" aria-label="KhabarChai হোম"><img class="logo"
                        src="{{ asset('assets/images/home-logo-v2.png') }}" alt="KhabarChai" width="948"
                        height="280"></a>
                <a class="app-search"
                    href="{{ \Illuminate\Support\Facades\Route::has('user.login') ? route('user.login') : route('user.home') }}"><span>লগইন</span><svg
                        class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
                        <path d="M10 17l5-5-5-5M15 12H4" />
                    </svg></a>
                <nav class="nav" aria-label="প্রধান নেভিগেশন">
                    <a class="is-current" href="{{ route('policy.terms') }}">Terms &amp; Conditions</a>
                    <a href="{{ route('public.home') }}#how-it-works">যেভাবে কাজ করে</a>
                    <a href="{{ route('public.home') }}#questions">প্রশ্ন ও উত্তর</a>
                    <a class="login" href="{{ route('user.home') }}">লগইন
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
                            <path d="M10 17l5-5-5-5M15 12H4" />
                        </svg></a>
                </nav>
            </div>
        </div>
    </header>

    <main id="main">
        <section class="pol-hero">
            <div class="wrap">
                <div class="pol-card">
                    <span class="pol-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>Legal · আইনি তথ্য</span>
                    <h1>@yield('heading_bn')<small>@yield('heading_en')</small></h1>
                    <p class="pol-date">সর্বশেষ হালনাগাদ: ২৯ নভেম্বর ২০২৬ · Last updated: 29 November 2026</p>

                    <nav class="pol-tabs" aria-label="Policies">
                        @foreach ($policyTabs as $routeName => $label)
                            <a href="{{ route($routeName) }}"
                                @if ($currentPolicy === $routeName) class="is-active" aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>

                    <div class="pol-lang" role="group" aria-label="ভাষা / Language">
                        <button type="button" data-lang="bn" aria-pressed="true">বাংলা</button>
                        <button type="button" data-lang="en" aria-pressed="false">English</button>
                    </div>
                </div>
                @yield('highlights')
            </div>
        </section>

        <div class="wrap">
            <div class="pol-head" aria-hidden="true"><span>বাংলা</span><span>English</span></div>
            <article class="policy" data-lang="bn">
                @yield('content')
            </article>
        </div>
    </main>

    <footer class="footer">
        <div class="wrap">
            <div class="footer-top">
                <div><a class="footer-logo" href="{{ route('public.home') }}"><img
                            src="{{ asset('assets/images/home-logo-v2.png') }}" alt="KhabarChai" width="948"
                            height="280" loading="lazy"></a>
                    <p>সাশ্রয়ে ভালো খাবার, অপচয় কমানোর অঙ্গীকার।</p>
                </div>
                <nav class="footer-nav" aria-label="ফুটার নেভিগেশন">
                    @foreach ($policyTabs as $routeName => $label)
                        <a href="{{ route($routeName) }}">{{ $label }}</a>
                    @endforeach
                    <a class="footer-cta" href="{{ route('user.home') }}">খাবার খুঁজুন</a>
                </nav>
            </div>
        </div>
    </footer>

    <div class="dock" role="navigation" aria-label="অ্যাপ নেভিগেশন">
        <a href="{{ route('policy.terms') }}" class="is-active" aria-current="page"><svg viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M7 3h7l5 5v13H7z" />
                <path d="M14 3v5h5M10 13h6M10 17h6" />
            </svg><span>শর্তাবলী</span></a>
        <a href="{{ route('public.home') }}#how-it-works"><svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01" />
            </svg><span>যেভাবে</span></a>
        <a href="{{ route('public.home') }}#questions"><svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7M12 17h.01" />
            </svg><span>প্রশ্ন</span></a>
        <a href="{{ route('public.home') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 11.5 12 4l9 7.5M5 10v10h5v-6h4v6h5V10" />
            </svg><span>হোম</span></a>
    </div>

    <script>
        (function() {
            var header = document.querySelector('.site-header');
            if (header) {
                var onScroll = function() {
                    header.classList.toggle('is-stuck', window.scrollY > 8);
                };
                onScroll();
                window.addEventListener('scroll', onScroll, {
                    passive: true
                });
            }
            var policy = document.querySelector('.policy');
            var buttons = document.querySelectorAll('.pol-lang button');
            buttons.forEach(function(button) {
                button.addEventListener('click', function() {
                    policy.setAttribute('data-lang', button.getAttribute('data-lang'));
                    buttons.forEach(function(other) {
                        other.setAttribute('aria-pressed', String(other === button));
                    });
                });
            });
        })();
    </script>
</body>

</html>
