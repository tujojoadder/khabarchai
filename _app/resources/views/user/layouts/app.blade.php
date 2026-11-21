<!DOCTYPE html>
<html lang="bn">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('shared.seo')
    <meta name="theme-color" content="#A6362C">

    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/app-icon-v2-192.png') }}">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Tiro+Bangla&family=Hind+Siliguri:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha384-PPIZEGYM1v8zp5Py7UjFb79S58UeqCL9pYVnVPURKEqvioPROaVAJKKLzvH2rDnI" crossorigin="anonymous">
    {{-- SweetAlert2 --}}
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.min.css" rel="stylesheet" integrity="sha384-dCW5imOdApH6OwpFau8cZNKjqVbJYnCA5q+8YsMYP3XwXKsV6Jfz1u6MZLnXaBsS" crossorigin="anonymous">

    {{-- নিজের user stylesheet --}}
    <link rel="stylesheet" href="{{ asset('assets/user/css/style.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/user/css/form-design.css') }}">
    {{-- page-specific css এখানে push হবে --}}
    @include('shared.datepicker-styles')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/food-placeholder.css') }}?v=20261030">
    <link rel="stylesheet" href="{{ asset('assets/css/request-feedback.css') }}">
<link rel="manifest" href="{{ asset('assets/user/manifest.json') }}">
<link rel="stylesheet" href="{{ asset('assets/css/install-prompt.css') }}?v=20261030">
<script src="{{ asset('assets/js/install-prompt.js') }}?v=20261030" defer></script>
<link rel="stylesheet" href="{{ asset('assets/css/food-card-media.css') }}?v=20261031-media-180px">
</head>

<body>
    @include('user.partials.location-guard')


    <nav class="top-navbar">
        <a href="{{ route('user.home') }}">
            <img style="width: 235px" src="{{ asset('assets/images/home-logo-v2.png') }}" alt="">

        </a>
        <ul class="nav-links">
            <li><a href="{{ route('user.home') }}" class="{{ request()->routeIs('user.home') ? 'active' : '' }}"><i
                        class="fa-solid fa-house"></i> হোম</a></li>
            <li><a href="{{ route('user.orders') }}" class="{{ request()->routeIs('user.orders') ? 'active' : '' }}"><i
                        class="fa-solid fa-bag-shopping"></i> অর্ডার</a></li>
            <li><a href="{{ route('user.following') }}"
                    class="{{ request()->routeIs('user.following') ? 'active' : '' }}"><i
                        class="fa-solid fa-store"></i> ফলো</a></li>
            <li><a href="{{ route('user.profile') }}"
                    class="{{ request()->routeIs('user.profile') ? 'active' : '' }}"><i class="fa-solid fa-user"></i>
                    প্রোফাইল</a></li>
        </ul>
        
        <a href="{{ route('user.cart') }}" class="btn-brand-outline">
            <i class="fa-solid fa-cart-shopping me-1"></i> কার্ট
            <span class="cart-badge {{ $cartCount ?? 0 ? '' : 'd-none' }}"
                data-cart-count>{{ $cartCount ?? 0 }}</span>
        </a>
    </nav>

    @if ($errors->any())
        <div class="container-app mx-auto px-3 pt-3" role="alert">
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        </div>
    @endif
    @yield('content')
    @if(request()->routeIs('user.profile')) @include('shared.copyright') @endif
    

    <nav class="bottom-nav">
        <a href="{{ route('user.home') }}" class="{{ request()->routeIs('user.home') ? 'active' : '' }}"><i
                class="fa-solid fa-house"></i> হোম</a>
        <a href="{{ route('user.orders') }}" class="{{ request()->routeIs('user.orders') ? 'active' : '' }}"><i
                class="fa-solid fa-bag-shopping"></i> অর্ডার</a>
        <a href="{{ route('user.following') }}" class="{{ request()->routeIs('user.following') ? 'active' : '' }}"><i
                class="fa-solid fa-store"></i> ফলো</a>
        <a href="{{ route('user.profile') }}" class="{{ request()->routeIs('user.profile') ? 'active' : '' }}"><i
                class="fa-solid fa-user"></i> প্রোফাইল</a>
    </nav>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
    @include('shared.datepicker-scripts')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.all.min.js" integrity="sha384-nLoOnA/BDh8A/jxqtckg4DumuCGOBYUnNJLZdQz/zfYNp3wcjGSoWTAzgko06G/2" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js" integrity="sha384-Udt767MMeKelGRBxaCfxX88YDLbViYdQ7T/gkRoB197Jf+OviZ+lsaRAOpS/MIjf" crossorigin="anonymous"></script>

    {{-- সব AJAX request এ CSRF token নিজে থেকে যাবে --}}
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        // Cart badge update (desktop navbar + mobile topbar duto-i). 0 hole lukiye jabe.
        window.setCartCount = function(n) {
            $('[data-cart-count]').text(n).toggleClass('d-none', !(parseInt(n, 10) > 0));
        };
    </script>


    {{-- প্রতিটা পেজের নিজস্ব script --}}
    @include('shared.session-guard')
    @stack('scripts')

    {{-- ===== Flash message (session status / success / error) → SweetAlert2 toast ===== --}}
    @if (session('status') || session('success') || session('error'))
        <script>
            $(function() {
                Swal.fire({
                    toast: true,
                    position: 'top',
                    icon: @json(session('error') ? 'error' : 'success'),
                    title: @json(session('error') ?? (session('success') ?? session('status'))),
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            });
        </script>
    @endif

    {{-- ===== Client-side image guard (jQuery + SweetAlert2) =====
         HOW TO ADD A NEW IMAGE FIELD LATER:
         Just add  class="js-image-validate" data-label="Whatever Label"
         to the new <input type="file"> — no JS changes needed anywhere.
         Runs BEFORE any other change handler on that input (capture phase),
         so an invalid file never reaches the page's own preview/handler logic. --}}
    <script>
        (function() {
            const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5MB — keep in sync with backend "max:5120"
            const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            const IMAGE_SELECTOR = '.js-image-validate';

            function humanSize(bytes) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function checkImageFile(inputEl) {
                if (!inputEl.files) return true; // not a real file input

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

            // Page-er preview logic theke call korar jonno
            window.claudeValidateImageInput = checkImageFile;

            // CAPTURE phase — input-er nijer change listener-er AGE fire hoy
            document.addEventListener('change', function(e) {
                if (e.target.matches && e.target.matches(IMAGE_SELECTOR)) {
                    checkImageFile(e.target);
                }
            }, true);

            // Submit-time safety net — generic, je kono form-e kaj kore
            $(document).on('submit', 'form', function(e) {
                let allOk = true;
                $(this).find(IMAGE_SELECTOR).each(function() {
                    if (!checkImageFile(this)) allOk = false;
                });
                if (!allOk) e.preventDefault();
            });
        })();
    </script>

@include('shared.install-prompt')
    <script src="{{ asset('assets/user/js/location-guard.js') }}?v=20261031-original-zip-gate"></script>
</body>

</html>


