<!DOCTYPE html>
<html lang="bn">

<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0A2118">
    <meta name="color-scheme" content="light">
    <meta name="description" content="@yield('meta_description', 'আজকের পিকআপ উইন্ডো, অর্ডার, লিস্টিং ও আয় এক নজরে।')">
    <title>@yield('title', 'ড্যাশবোর্ড')— {{ auth('restaurant')->user()->name ?? 'পার্টনার' }}</title>

    <link rel="manifest" href="{{ asset('assets/restaurant/manifest.json') }}">
    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/app-icon-v2-192.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="পার্টনার">

    {{-- ফন্ট ও Bootstrap/FontAwesome এখনও CDN থেকে আসছে — এগুলো নিজে হোস্ট করতে চাইলে জানাও, লোকাল কপি করে দেব --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha384-PPIZEGYM1v8zp5Py7UjFb79S58UeqCL9pYVnVPURKEqvioPROaVAJKKLzvH2rDnI" crossorigin="anonymous">
    {{-- <head>
    <meta name="robots" content="noindex, nofollow"> এর ভেতর, বাকি CDN link গুলোর সাথে --}}
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.min.css" rel="stylesheet" integrity="sha384-dCW5imOdApH6OwpFau8cZNKjqVbJYnCA5q+8YsMYP3XwXKsV6Jfz1u6MZLnXaBsS" crossorigin="anonymous">
    {{-- লোকাল static css --}}
    <link rel="stylesheet" href="{{ asset('assets/restaurant/css/style.css') }}?v=20261029-errors">
    {{-- datepicker --}}
    @include('shared.datepicker-styles')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/request-feedback.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/install-prompt.css') }}?v=20261030">
<script src="{{ asset('assets/js/install-prompt.js') }}?v=20261030" defer></script>
<link rel="stylesheet" href="{{ asset('assets/css/food-card-media.css') }}?v=20261031-media-180px">
</head>

<body class="rest-body">
    @include('user.partials.location-guard')

    <div class="offline-bar">ইন্টারনেট নেই — নতুন তথ্য ও পরিবর্তন সংরক্ষণ করা যাচ্ছে না</div>
    <div class="side-scrim" data-nav-close></div>

    @include('restaurant.partials.sidebar')

    <header class="rest-topbar">
        @yield('topbar')
    </header>

    <header class="rest-mobile-header">
        <button class="menu-btn" data-nav-open type="button" aria-label="মেনু খুলুন"><i
                class="fa-solid fa-bars"></i></button>
        @yield('mobile_brand')
        
    </header>

    <main class="rest-main">
        @include('restaurant.partials.alerts')
        @yield('content')
    
    @if(request()->routeIs('restaurant.profile.index')) @include('shared.copyright') @endif
</main>

    @if(array_key_exists('fab', $__env->getSections()))
        @yield('fab')
    @else
        <a href="{{ route('restaurant.food-listings.create') }}" class="rest-fab" aria-label="নতুন লিস্টিং যোগ করুন"><i
                class="fa-solid fa-plus"></i></a>
    @endif

    <nav class="rest-bottomnav">
        <a href="{{ route('restaurant.dashboard') }}"
            class="{{ request()->routeIs('restaurant.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-gauge-high"></i>ড্যাশবোর্ড
        </a>

        <a href="{{ route('restaurant.food-listing.index') }}"
            class="{{ request()->routeIs('restaurant.food-listing.*', 'restaurant.food-listings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-box-open"></i>লিস্টিং
        </a>

        <a href="{{ route('restaurant.order.index') }}"
            class="{{ request()->routeIs('restaurant.order.*') ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i>অর্ডার
        </a>

        <a href="{{ route('restaurant.payout.index') }}"
            class="{{ request()->routeIs('restaurant.payout.*', 'restaurant.payouts.*') ? 'active' : '' }}">
            <i class="fa-solid fa-wallet"></i>আয়
        </a>

        <a href="{{ route('restaurant.profile.index') }}"
            class="{{ request()->routeIs('restaurant.profile.*') ? 'active' : '' }}">
            <i class="fa-solid fa-store"></i>দোকান
        </a>
    </nav>

    <div class="rest-toast" id="restToast" role="status" aria-live="polite"></div>

    @stack('modals')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
    @include('shared.datepicker-scripts')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.all.min.js" integrity="sha384-nLoOnA/BDh8A/jxqtckg4DumuCGOBYUnNJLZdQz/zfYNp3wcjGSoWTAzgko06G/2" crossorigin="anonymous"></script>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    {{-- লোকাল static js --}}
    <script src="{{ asset('assets/restaurant/js/app.js') }}?v=20261030-install"></script>

    @include('shared.session-guard')
    @stack('scripts')

    {{-- ===== Client-side image guard (jQuery + SweetAlert2) =====
     Requires jQuery + SweetAlert2 to be loaded from the main layout.

     HOW TO ADD A NEW IMAGE FIELD LATER:
     Just add  class="js-image-validate" data-label="Whatever Label"
     to the new <input type="file"> — no JS changes needed anywhere,
     no page-specific script needed. Runs BEFORE any other change
     handler on that input (capture phase), so an invalid file never
     reaches the page's own preview/handler logic. --}}
    <script>
        (function() {
            const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5MB — keep in sync with backend "max:5120"
            const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            const IMAGE_SELECTOR = '.js-image-validate';

            function humanSize(bytes) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function checkImageFile(inputEl) {
                if (!inputEl.files) return true;

                const $input = $(inputEl);
                const label = $input.data('label') || 'ছবি';
                const file = inputEl.files[0];
                if (!file) return true;

                if (!ALLOWED_TYPES.includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'ভুল ফাইল টাইপ',
                        text: label + ' এর জন্য শুধু JPG, PNG বা WEBP ছবি আপলোড করা যাবে।'
                    });
                    inputEl.value = '';
                    return false;
                }

                if (file.size > MAX_IMAGE_BYTES) {
                    Swal.fire({
                        icon: 'error',
                        title: 'ফাইল সাইজ বেশি বড়',
                        text: label + ' এর সাইজ (' + humanSize(file.size) +
                            ') সর্বোচ্চ 5MB এর বেশি হতে পারবে না।'
                    });
                    inputEl.value = '';
                    return false;
                }

                return true;
            }

            window.claudeValidateImageInput = checkImageFile;

            // CAPTURE phase — runs before any page-specific handler, then also
            // sets the inline preview + toggles has-image if inside a
            // .js-image-upload box.
            document.addEventListener('change', function(e) {
                if (!(e.target.matches && e.target.matches(IMAGE_SELECTOR))) return;

                const ok = checkImageFile(e.target);
                const $box = $(e.target).closest('.js-image-upload');
                if (!$box.length) return;

                if (ok && e.target.files[0]) {
                    $box.find('.js-upload-preview').attr('src', URL.createObjectURL(e.target.files[0]));
                    $box.addClass('has-image');
                } else {
                    $box.removeClass('has-image');
                    $box.find('.js-upload-preview').attr('src', '');
                }
            }, true);

            // Clicking anywhere on the box (except the remove button) opens the picker
            $(document).on('click', '.js-image-upload', function(e) {
                if ($(e.target).closest('.js-upload-remove').length) return;
                this.querySelector('input[type="file"]')?.click();
            });

            // Remove button clears file + preview, without reopening the picker
            $(document).on('click', '.js-upload-remove', function(e) {
                e.stopPropagation();
                const $box = $(this).closest('.js-image-upload');
                $box.find('input[type="file"]').val('');
                $box.find('.js-upload-preview').attr('src', '');
                $box.removeClass('has-image');
            });

            // Submit-time safety net — generic, any form.
            $(document).on('submit', 'form', function(e) {
                let allOk = true;
                $(this).find(IMAGE_SELECTOR).each(function() {
                    if (!checkImageFile(this)) allOk = false;
                });
                if (!allOk) e.preventDefault();
            });
        })();
    </script>
    {{--   <script>
        $('#foodListingsTable').on('preXhr.dt', function() {
            const footer = document.querySelector('#foodListingsTable_wrapper .dt-footer');
            if (footer) footer.style.display = 'none';
        });
    </script> --}}

    @include('shared.install-prompt')
    <script src="{{ asset('assets/user/js/location-guard.js') }}?v=20261031-original-zip-gate"></script>
</body>

</html>


