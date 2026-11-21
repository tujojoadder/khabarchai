@extends('user.layouts.app')

@section('title', 'এক্সপ্লোর — KhabarChai')

@push('styles')
    <style>
        /* filter/search cholar somoy purono card gulo "disabled" dekhabe */
        .is-filtering {
            opacity: .45;
            pointer-events: none;
            cursor: not-allowed;
            transition: opacity .15s ease;
        }

        /* ---- Nicer empty state (khabar / dokan na thakle) ---- */
        .no-result {
            grid-column: 1 / -1;
            flex: 0 0 100%;
            min-width: 100%;
            text-align: center;
            padding: 2.2rem 1.25rem;
            margin: .5rem 0;
            background: var(--color-surface, #fff);
            border: 1.5px dashed var(--color-border-strong, #e3d9d0);
            border-radius: var(--radius-lg, 18px);
        }

        .no-result-icon {
            width: 76px;
            height: 76px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            color: var(--color-primary, #A6362C);
            background: var(--color-primary-tint, #fbeceb);
            box-shadow: 0 0 0 8px rgba(166, 54, 44, .06);
        }

        .no-result h5 {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0 0 .35rem;
            color: var(--color-text, #2b2b2b);
        }

        .no-result p {
            font-size: .85rem;
            color: var(--color-text-muted, #777);
            margin: 0 auto;
            max-width: 290px;
            line-height: 1.55;
        }

        .no-result-btn {
            margin-top: 1rem;
            border: 0;
            background: var(--color-primary, #A6362C);
            color: #fff;
            font-weight: 700;
            font-size: .85rem;
            padding: .6rem 1.3rem;
            border-radius: 999px;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('assets/user/css/home.css') }}?v=20261031-sm-md-spacing">
    <style>
        .load-more-btn {
            display: block;
            margin: .5rem auto 1.5rem;
            padding: .65rem 1.6rem;
            border: 1.5px solid var(--color-primary, #A6362C);
            background: transparent;
            color: var(--color-primary, #A6362C);
            font-weight: 700;
            font-size: .9rem;
            border-radius: 999px;
        }

        .load-more-btn:hover {
            background: var(--color-primary-tint, #fbeceb);
        }

        /* ---- prothom load-e shudhu loader; load shesh hole sob ek-sathe ---- */
        .listing-loader {
            display: none;
            align-items: center;
            justify-content: center;
            padding: 4rem 0;
            font-size: 1.8rem;
            color: var(--color-primary, #A6362C);
        }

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

        .load-wrap.is-loading .listing-loader {
            display: flex;
        }

        .load-wrap.is-loading>.load-target {
            display: none !important;
        }
    </style>
@endpush

@section('content')
    <div class="mobile-page-topbar">
        <a href="{{ route('user.home') }}" class="icon-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>এক্সপ্লোর</h1>
    </div>

    <div class="container-app mx-auto">

        {{-- <h1 class="d-none d-lg-block mt-4 mb-3" style="font-size:1.6rem;">এক্সপ্লোর</h1>
 --}}
        <div class="explore-sticky mt-3">
            <div class="px-3 px-lg-0">
                <div class="search-bar" style="margin-top:0;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="explore-search" placeholder="খাবার বা দোকান খুঁজুন" autocomplete="off">
                    <i class="fa-solid fa-xmark" id="clear-search" style="display:none;"></i>
                </div>
            </div>
            <div class="chip-scroll mt-3" id="category-chips">
                <a href="#" class="chip active" data-type-id=""><i class="fa-solid fa-store"></i> সব</a>
                @foreach ($restaurantTypes as $type)
                    <a href="#" class="chip" data-type-id="{{ $type->id }}"><i class="fa-solid fa-utensils"></i>
                        {{ $type->name }}</a>
                @endforeach
            </div>
        </div>

        <div class="load-wrap is-loading" id="exploreWrap">
            <div class="listing-loader"><i class="fa-solid fa-spinner fa-spin"></i></div>

            <div class="load-target">

                {{-- ================= দোকান (20 কিমির মধ্যে) ================= --}}
                <div id="shops">
                    <div class="section-title-row mt-3">
                        <h2 style="font-size:1.15rem;">দোকান <span id="shop-count" class="text-muted"
                                style="font-size:.8rem;font-weight:600;"></span></h2>
                    </div>
                    <div class="shop-grid" id="shop-list"></div>
                    <div id="shop-empty"></div>
                    <button type="button" class="load-more-btn" id="shop-more" style="display:none;">আরও দোকান
                        দেখুন</button>

                    {{-- hidden data engine --}}
                    <div class="d-none">{{ $dataTable->table() }}</div>
                </div>

                {{-- ================= খাবার ================= --}}
                <div class="explore-count">
                    <span><strong id="food-count">0</strong> টি অফার পাওয়া গেছে</span>
                    <select class="explore-sort" id="sort-by">
                        <option value="discount">বেশি ছাড় আগে</option>
                        <option value="price">কম দাম আগে</option>
                        <option value="distance">কাছের আগে</option>
                    </select>
                </div>

                <div class="food-grid pb-4" id="food-list"></div>

                <div id="food-empty"></div>
                <button type="button" class="load-more-btn" id="food-more" style="display:none;">আরও অফার দেখুন</button>

                {{-- hidden data engine --}}
                <div class="d-none">{{ $foodTable->table() }}</div>

            </div>{{-- /.load-target --}}
        </div>{{-- /#exploreWrap --}}
    </div>
@endsection

@push('scripts')
    <script>
        // Shared empty-state card + "ফিল্টার মুছুন" reset
        window.emptyCard = function(icon, title, sub, filtered) {
            return '<div class="no-result"><div class="no-result-icon"><i class="fa-solid ' + icon + '"></i></div>' +
                '<h5>' + title + '</h5><p>' + sub + '</p>' +
                (filtered ?
                    '<button type="button" class="no-result-btn js-reset-filters"><i class="fa-solid fa-rotate-left"></i> ফিল্টার মুছুন</button>' :
                    '') +
                '</div>';
        };
        window.filtersActive = function() {
            var q = ($('#searchInput').val() || $('#explore-search').val() || '').trim();
            return !!($('#category-chips .chip.active').data('type-id') || q);
        };
        $(document).on('click', '.js-reset-filters', function() {
            $('#category-chips .chip').removeClass('active').first().addClass('active');
            $('#searchInput, #explore-search').val('');
            $('#searchClear, #clear-search').addClass('d-none').hide();
            if (typeof updateMoreLink === 'function') updateMoreLink();
            ['#shopsTable', '#foodsTable', '#exploreShopsTable', '#exploreFoodsTable'].forEach(function(id) {
                if ($.fn.DataTable.isDataTable(id)) $(id).DataTable().ajax.reload();
            });
        });
    </script>

    {{-- URL theke (?q= / ?type_id=) initial state; DataTable init-er AGE cholbe --}}
    <script>
        (function() {
            var p = new URLSearchParams(window.location.search);
            var q = p.get('q') || '',
                t = p.get('type_id') || '';
            if (q) {
                $('#explore-search').val(q);
                $('#clear-search').show();
            }
            if (t) {
                var $c = $('#category-chips .chip[data-type-id="' + t + '"]');
                if ($c.length) {
                    $('#category-chips .chip').removeClass('active');
                    $c.addClass('active');
                }
            }
        })();

        // Shudhu PROTHOM load-e loader: duita table-er prothom draw shesh hole-i sob dekhabe.
        // Tarpor filter/search/sort-e kono loader nai, card gulo sorasori bodle jay.
        (function() {
            var pending = {
                exploreShopsTable: true,
                exploreFoodsTable: true
            };
            $(document).on('draw.dt error.dt', function(e) {
                if (!pending.hasOwnProperty(e.target.id)) return;
                pending[e.target.id] = false;
                if (pending.exploreShopsTable || pending.exploreFoodsTable) return;
                $('#exploreWrap').removeClass('is-loading');
                if (window.location.hash === '#shops') {
                    var el = document.getElementById('shops');
                    if (el) el.scrollIntoView();
                }
            });
        })();

        window.renderExploreShops = function(api) {
            var info = api.page.info();
            var $g = $('#shop-list').empty();
            api.rows().data().each(function(row) {
                $g.append(row.card);
            });
            $('#shop-count').text('(' + info.recordsDisplay + ')');
            var f = filtersActive();
            $('#shop-empty').html(info.recordsDisplay === 0 ? emptyCard('fa-shop',
                f ? 'কোনো দোকান মেলেনি' : 'কাছাকাছি কোনো দোকান নেই',
                f ? 'অন্য ক্যাটাগরি বা অন্য নামে খুঁজে দেখুন।' :
                'আপনার লোকেশনের ২০ কিমির মধ্যে এখনো কোনো দোকান যুক্ত হয়নি।',
                f) : '');
            $('#shop-more').toggle(info.recordsDisplay > info.length);
        };

        window.renderExploreFoods = function(api) {
            var info = api.page.info();
            var $g = $('#food-list').empty();
            api.rows().data().each(function(row) {
                $g.append(row.card);
            });
            $('#food-count').text(info.recordsDisplay);
            var f = filtersActive();
            $('#food-empty').html(info.recordsDisplay === 0 ? emptyCard('fa-bowl-food',
                f ? 'কোনো ফলাফল পাওয়া যায়নি' : 'এখন কোনো অফার নেই',
                f ? 'অন্য ক্যাটাগরি বা অন্য শব্দে খুঁজে দেখুন।' :
                'কাছের দোকানগুলো নতুন অফার দিলে এখানে দেখতে পাবেন। একটু পরে আবার দেখুন।',
                f) : '');
            $('#food-more').toggle(info.recordsDisplay > info.length);
        };
    </script>

    <script>
        // Filter / search / pager cholar somoy shudhu ager card gulo dim + disabled thake (loader nai)
        (function() {
            var targets = {
                exploreShopsTable: '#shop-list',
                exploreFoodsTable: '#food-list'
            };
            $(document).on('preXhr.dt', function(e) {
                var sel = targets[e.target.id];
                if (sel) $(sel).addClass('is-filtering');
            });
            $(document).on('draw.dt error.dt', function(e) {
                var sel = targets[e.target.id];
                if (sel) $(sel).removeClass('is-filtering');
            });
        })();
    </script>

    {{ $dataTable->scripts() }}
    {{ $foodTable->scripts() }}

    <script>
        $(function() {
            var PAGE = {{ \App\DataTables\ExploreRestaurantsDataTable::PAGE_SIZE }};
            var timer;

            function reload(which) {
                if (which !== 'foods') {
                    var s = $('#exploreShopsTable').DataTable();
                    s.page.len(PAGE);
                    s.ajax.reload();
                }
                var f = $('#exploreFoodsTable').DataTable();
                f.page.len(PAGE);
                f.ajax.reload();
            }

            // chips
            $('#category-chips').on('click', '.chip', function(e) {
                e.preventDefault();
                $('#category-chips .chip').removeClass('active');
                $(this).addClass('active');
                reload();
            });

            // live search (debounce) + ✕ clear
            $('#explore-search').on('input', function() {
                $('#clear-search').toggle(this.value !== '');
                clearTimeout(timer);
                timer = setTimeout(reload, 300);
            });
            $('#clear-search').on('click', function() {
                clearTimeout(timer);
                $('#explore-search').val('').focus();
                $(this).hide();
                reload();
            });

            // sort (shudhu food)
            $('#sort-by').on('change', function() {
                reload('foods');
            });

            // "আরও দেখুন" -> page size barbe
            $('#shop-more').on('click', function() {
                var t = $('#exploreShopsTable').DataTable();
                t.page.len(t.page.len() + PAGE).draw();
            });
            $('#food-more').on('click', function() {
                var t = $('#exploreFoodsTable').DataTable();
                t.page.len(t.page.len() + PAGE).draw();
            });
        });
    </script>
@endpush
