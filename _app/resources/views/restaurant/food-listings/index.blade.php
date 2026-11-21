@extends('restaurant.layouts.app')

@section('title', 'লিস্টিং ')

@section('topbar')
    <div>
        <h5>আজকের লিস্টিং</h5>
        <div class="sub">{{ $listingsCount ?? 0 }}টি লিস্টিং · {{ $boxesLeftTotal ?? 0 }} বক্স এখনও বাকি</div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('restaurant.food-listings.create') }}" class="btn  btn-rest-primary px-3"><i
                class="fa-solid fa-plus me-1"></i>নতুন লিস্টিং</a>
        
        <a href="{{ route('restaurant.profile.index') }}"><img class="avatar-chip"
                src="{{ \App\Models\FoodListing::resolveResturantImageUrl($restaurant->logo_url) }}" alt="দোকানের ছবি"></a>
    </div>
@endsection

@section('mobile_brand')
    <div class="brand">লিস্টিং<small>{{ $boxesLeftTotal ?? 0 }} বক্স এখনও বাকি</small></div>
@endsection

@section('content')
<p class="text-muted mb-3">শুধু আজকের পিকআপের লিস্টিং · {{ today()->format('d-m-Y') }}</p>

    <div class="search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" id="listingSearch" placeholder="খাবারের নাম খুঁজুন" aria-label="লিস্টিং খুঁজুন">
    </div>

    <div class="seg" role="tablist" aria-label="লিস্টিং ফিল্টার">
        <button class="active" data-filter="all">সব <span class="n">{{ $counts['all'] ?? 0 }}</span></button>
        <button data-filter="active">চালু <span class="n">{{ $counts['active'] ?? 0 }}</span></button>
        <button data-filter="sold_out">শেষ <span class="n">{{ $counts['sold_out'] ?? 0 }}</span></button>
        <button data-filter="expired">মেয়াদ শেষ <span class="n">{{ $counts['expired'] ?? 0 }}</span></button>
    </div>

    {{-- fetch চলাকালীন এই স্পিনার দেখানো হয়, table + footer সেই সময় আড়াল থাকে --}}
    <div class="listing-loader" data-loader style="display:none">
        <i class="fa-solid fa-spinner fa-spin"></i>
    </div>

    {{-- Yajra DataTable renders into here — one <td> per row holds the full card markup --}}
    <table id="foodListingsTable" style="width:100%">
        <tbody class="listing-grid"></tbody>
    </table>

    <div class="empty" data-empty style="display:none">
        <i class="fa-regular fa-folder-open"></i>
        <b>এই ফিল্টারে কোনো লিস্টিং নেই</b>
        অন্য ফিল্টার দেখুন, বা নতুন একটি লিস্টিং যোগ করুন।
    </div>

@endsection

@section('fab')
    <a href="/restaurant/food-listings?create=1" class="rest-fab" aria-label="নতুন লিস্টিং যোগ করুন"><i
            class="fa-solid fa-plus"></i></a>
@endsection

@push('styles')
    <style>
        /* Strip the table chrome — the grid classes/CSS from the original
                                                                                                                                                                                                                       design still come from your main stylesheet via .listing-grid */
        #foodListingsTable {
            border: 0;
            width: 100%;
        }

        #foodListingsTable thead {
            display: none;
        }

        #foodListingsTable tbody.listing-grid tr {
            display: contents;
        }

        #foodListingsTable tbody.listing-grid td {
            display: contents;
            padding: 0;
            border: 0;
        }

        /* Pagination footer: page-info text + Previous / numbers / Next */
        #foodListingsTable_wrapper .dt-footer {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .6rem;
            margin-top: 1.5rem;
        }

        #foodListingsTable_wrapper .dataTables_info {
            font-size: .82rem;
            color: var(--ink-faint);
            order: 2;
        }

        #foodListingsTable_wrapper .dataTables_paginate {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .35rem;
            order: 1;
        }

        #foodListingsTable_wrapper .dataTables_paginate .paginate_button {
            min-width: 36px;
            height: 36px;
            padding: 0 .7rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border-strong, #d3dbd4);
            border-radius: 10px;
            background: var(--surface, #fff);
            color: var(--ink, #101713);
            font-size: .85rem;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
            text-decoration: none;
            transition: background .15s ease, border-color .15s ease, color .15s ease, transform .1s ease, opacity .15s ease;
        }

        /* Previous / Next as compact icon buttons */
        #foodListingsTable_wrapper .dataTables_paginate .paginate_button.previous,
        #foodListingsTable_wrapper .dataTables_paginate .paginate_button.next {
            width: 36px;
            padding: 0;
            font-size: .75rem;
            border-radius: 50%;
        }

        #foodListingsTable_wrapper .dataTables_paginate .paginate_button:hover:not(.disabled):not(.current) {
            border-color: var(--primary, #1f7a4d);
            color: var(--primary, #1f7a4d);
            background: var(--primary-tint, #e4f2ea);
        }

        #foodListingsTable_wrapper .dataTables_paginate .paginate_button:active:not(.disabled) {
            transform: scale(.94);
        }

        #foodListingsTable_wrapper .dataTables_paginate .paginate_button.disabled {
            opacity: .35;
            pointer-events: none;
        }

        #foodListingsTable_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--primary, #1f7a4d);
            border-color: var(--primary, #1f7a4d);
            color: #fff;
        }

        /* ellipsis ("…") that DataTables inserts for skipped page ranges */
        #foodListingsTable_wrapper .dataTables_paginate span {
            display: flex;
            gap: .35rem;
        }

        /* ===== Loading state =====
                                                                                                                                   fetch চলাকালীন spinner (.listing-loader) দেখানো হয়, আর নিচের
                                                                                                                                   table (কার্ড গ্রিড) + pagination footer পুরোপুরি আড়াল থাকে,
                                                                                                                                   যাতে অন্য ট্যাবের পুরনো data/pagination মুহূর্তের জন্যও চোখে না পড়ে। */
        .listing-loader {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 0;
            font-size: 1.6rem;
            color: var(--primary, #1f7a4d);
        }

        /* fa-spin কখনো কখনো OS-এর "reduce motion" সেটিং বা CSS conflict-এর
                                                                                                                   কারণে কাজ করে না, তাই নিজস্ব keyframe দিয়ে জোর করে spin করানো হলো */
        .listing-loader i {
            animation: listingSpin 1.6s linear infinite !important;
        }

        @keyframes listingSpin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        #foodListingsTable_wrapper.is-loading table,
        #foodListingsTable_wrapper.is-loading .dt-footer {
            display: none !important;
        }
    </style>
@endpush

@push('scripts')
    {{-- Yajra's own scripts()/table() helpers are skipped on purpose here —
         they'd force a default DataTables table look. We init it ourselves
         so the card grid UI stays exactly as before. --}}
    <script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.11/js/jquery.dataTables.min.js" integrity="sha384-xbKh5PcHqYD2znaTJ+mPamIq8ERw8yRfp72NI8CGRg51FffJAXidmePtdkmCjEh9" crossorigin="anonymous"></script>

    <script>
        (function() {
            const filterBtns = document.querySelectorAll('.seg [data-filter]');
            const searchInput = document.getElementById('listingSearch');
            const emptyState = document.querySelector('[data-empty]');
            const loaderEl = document.querySelector('[data-loader]');

            const state = {
                filter: 'all'
            };

            // প্রথমবার page load-এ loader/hide/scroll কিছুই লাগবে না —
            // শুধু page change / filter change / search-এর সময় এগুলো কাজ করবে।
            let isFirstLoad = true;

            // প্রথমবার ajax request DataTable init হওয়ার সাথে সাথেই ছোড়ে দেয় —
            // তাই preXhr listener bind হওয়ার আগেই সেই request চলে যেতে পারে।
            // এজন্য init করার আগেই loader manually দেখিয়ে দেওয়া হলো।
            if (loaderEl) loaderEl.style.display = 'flex';

            // fetch শুরু হওয়ার সাথে সাথে loader দেখাও, table/footer আড়াল —
            // এই listener DataTable init-এর আগেই bind করা হলো, যাতে প্রথম
            // request-এর preXhr event ও এটা ধরতে পারে।
            $('#foodListingsTable').on('preXhr.dt', function() {
                document.querySelector('#foodListingsTable_wrapper')?.classList.add('is-loading');
                if (loaderEl) loaderEl.style.display = 'flex';
            });

            const table = $('#foodListingsTable').DataTable({
                processing: false,
                serverSide: true,
                ordering: false,
                lengthChange: false,
                searching: true,
                pageLength: 12,
                pagingType: 'simple_numbers', // Previous, page numbers, Next
                dom: 'rt<"dt-footer"ip>', // i = "পাতা X/Y" text, p = pagination
                ajax: {
                    url: '{{ route('restaurant.food-listing.index') }}',
                    data: function(d) {
                        d.status_filter = state.filter;
                    }
                },
                columns: [{
                    data: 'card',
                    name: 'card'
                }],
                language: {
                    zeroRecords: '',
                    emptyTable: '',
                    processing: '',
                    info: 'মোট _TOTAL_ টির মধ্যে _START_–_END_ দেখাচ্ছে',
                    infoEmpty: '',
                    infoFiltered: '',
                    paginate: {
                        previous: '<i class="fa-solid fa-chevron-left"></i>',
                        next: '<i class="fa-solid fa-chevron-right"></i>'
                    }
                },
                drawCallback: function() {
                    const total = this.api().page.info().recordsTotal;
                    emptyState.style.display = total === 0 ? 'block' : 'none';

                    // নতুন data render হয়ে গেছে — loader সরিয়ে table + footer ফিরিয়ে আনো।
                    // preXhr.dt-তে যা hide করা হয়েছিল, এখানে ঠিক তার উল্টোটা করে
                    // hide/show জোড়া মিলিয়ে দেওয়া হলো (আগে এই show অংশটাই মিসিং ছিল)।
                    document.querySelector('#foodListingsTable_wrapper')?.classList.remove('is-loading');
                    if (loaderEl) loaderEl.style.display = 'none';

                    if (!isFirstLoad) {
                        // সার্চ বক্স (.search-wrap) পর্যন্ত scroll — এতে সার্চ বক্স
                        // আর তার নিচের ফিল্টার ট্যাবগুলো দুটোই সবসময় দৃশ্যমান থাকে।
                        const target = document.querySelector('.search-wrap');
                        const offset = target.getBoundingClientRect().top + window.pageYOffset -
                            90; // sticky topbar/mobile header-এর জন্য গ্যাপ
                        window.scrollTo({
                            top: offset,
                            behavior: 'smooth'
                        });
                    }
                    isFirstLoad = false;
                }
            });

            filterBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    filterBtns.forEach(function(b) {
                        b.classList.remove('active');
                    });
                    btn.classList.add('active');
                    state.filter = btn.dataset.filter;
                    table.ajax.reload();
                });
            });

            let searchTimer;
            searchInput?.addEventListener('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function() {
                    table.search(searchInput.value.trim()).draw();
                }, 300);
            });
        })();
    </script>
@endpush
