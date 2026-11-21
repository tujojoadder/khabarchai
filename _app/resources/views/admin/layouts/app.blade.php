<!DOCTYPE html>
<html lang="bn">

<head>
    <meta name="robots" content="noindex, nofollow">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ড্যাশবোর্ড') — KhabarChai অ্যাডমিন</title>

    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}" type="image/png">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    {{-- Font Awesome --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" integrity="sha384-PPIZEGYM1v8zp5Py7UjFb79S58UeqCL9pYVnVPURKEqvioPROaVAJKKLzvH2rDnI" crossorigin="anonymous">
    {{-- DataTables --}}
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet" integrity="sha384-ok3J6xA9oQqai5C9ytYveFsBeKgoGk4T+NExsr6hoIKjZdv9SJcmx2mafwUWRNf9" crossorigin="anonymous">
    {{-- SweetAlert2 --}}
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.min.css" rel="stylesheet" integrity="sha384-dCW5imOdApH6OwpFau8cZNKjqVbJYnCA5q+8YsMYP3XwXKsV6Jfz1u6MZLnXaBsS" crossorigin="anonymous">

    {{-- নিজের admin stylesheet --}}
    <link href="{{ asset('assets/admin/css/style.css') }}?v=20261030-brand" rel="stylesheet">
    {{-- datepicker --}}

    {{-- page-specific css এখানে push হবে --}}
    @include('shared.datepicker-styles')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/request-feedback.css') }}">
<link rel="manifest" href="{{ asset('assets/admin/manifest.json') }}">
<link rel="stylesheet" href="{{ asset('assets/css/install-prompt.css') }}?v=20261030">
<script src="{{ asset('assets/js/install-prompt.js') }}?v=20261030" defer></script>
<link rel="stylesheet" href="{{ asset('assets/admin/css/bottom-nav.css') }}?v=20261030">
<link rel="stylesheet" href="{{ asset('assets/css/food-card-media.css') }}?v=20261031-media-180px">
</head>

<body>

    {{-- Mandatory location gate — পুরো app এর জন্য, GPS/permission বন্ধ হলে screen block করে --}}


    <div class="app-shell">

        @include('admin.partials.sidebar')

        <div class="sidebar-backdrop"></div>

        <div class="main-wrap">

            @include('admin.partials.topbar')

            <main class="page-content">

                <div class="page-header">
                    <div>
                        <h1>@yield('page_title', 'ড্যাশবোর্ড')</h1>
                        {{-- <p class="breadcrumb">
                            <a href="{{ url('admin/dashboard') }}">হোম</a>
                            @hasSection('breadcrumb')
                                / @yield('breadcrumb')
                            @else
                                / <span class="active">@yield('page_title', 'ড্যাশবোর্ড')</span>
                            @endif
                        </p> --}}
                    </div>
                    @yield('page_actions')
                </div>

                @include('admin.partials.alerts')

                @yield('content')
    

            @if(request()->routeIs('admin.profile')) @include('shared.copyright') @endif
</main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
    @include('shared.datepicker-scripts')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js" integrity="sha384-Udt767MMeKelGRBxaCfxX88YDLbViYdQ7T/gkRoB197Jf+OviZ+lsaRAOpS/MIjf" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js" integrity="sha384-PgPBH0hy6DTJwu7pTf6bkRqPlf/+pjUBExpr/eIfzszlGYFlF9Wi9VTAJODPhgCO" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" integrity="sha384-NrKB+u6Ts6AtkIhwPixiKTzgSKNblyhlk0Sohlgar9UHUBzai/sgnNNWWd291xqt" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.all.min.js" integrity="sha384-nLoOnA/BDh8A/jxqtckg4DumuCGOBYUnNJLZdQz/zfYNp3wcjGSoWTAzgko06G/2" crossorigin="anonymous"></script>

    {{-- আগের admin-script.js এর কোড এখানে --}}
    <script src="{{ asset('assets/admin/js/app.js') }}?v=20261030-bottom-nav"></script>

    {{-- Mandatory location gate script — app.js এর পরে, সব পেজেই লোড হবে --}}


    {{-- datepicker --}}



    {{-- প্রতিটা পেজের নিজস্ব script --}}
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

            window.claudeValidateImageInput = checkImageFile;

            // CAPTURE phase, on document, native addEventListener — this fires
            // BEFORE the input's own change listener (which runs at "target"
            // phase). So if the file is invalid, we clear it here first; the
            // page's own preview code then sees an empty input and does nothing.
            document.addEventListener('change', function(e) {
                if (e.target.matches && e.target.matches(IMAGE_SELECTOR)) {
                    checkImageFile(e.target);
                }
            }, true);

            // Submit-time safety net — generic, works on any form.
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
@include('admin.partials.bottom-nav')
</body>

</html>

