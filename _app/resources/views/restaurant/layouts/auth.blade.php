<!DOCTYPE html>
<html lang="bn">

<head>
    <meta name="robots" content="noindex, nofollow">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <meta name="theme-color" content="#0A2118">
    <meta name="color-scheme" content="light">

    <meta name="description" content="@yield('meta_description', 'রেস্টুরেন্ট পার্টনার লগইন')">

    <title>@yield('title', 'লগইন') — {{ config('app.name', 'খাবার') }}</title>

    <link rel="manifest" href="{{ asset('assets/restaurant/manifest.json') }}">

    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/app-icon-v2-192.png') }}">

    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="পার্টনার">

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@500;600;700&display=swap"
        rel="stylesheet">

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha384-PPIZEGYM1v8zp5Py7UjFb79S58UeqCL9pYVnVPURKEqvioPROaVAJKKLzvH2rDnI" crossorigin="anonymous">

    {{-- Auth CSS --}}
    <link rel="stylesheet" href="{{ asset('assets/restaurant/css/style.css') }}">

    @stack('styles')
</head>

<body class="rest-auth-body">

    <main class="rest-auth-main">
        @yield('content')
    
    </main>

    <div class="rest-toast" id="restToast" role="status" aria-live="polite"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <script src="{{ asset('assets/restaurant/js/app.js') }}"></script>

    @stack('scripts')

</body>

</html>

