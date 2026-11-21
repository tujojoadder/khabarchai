@extends('admin.layouts.app')
@section('title', 'রেস্টুরেন্ট ম্যানেজমেন্ট')

@section('page_title', 'রেস্টুরেন্ট ম্যানেজমেন্ট')

@php
    $statCards = [
        [
            'key' => 'active',
            'label' => 'সক্রিয় রেস্টুরেন্ট',
            'value' => $stats['active'],
            'icon' => 'fa-store',
            'tone' => 'tone-success',
        ],
        [
            'key' => 'pending',
            'label' => 'অনুমোদনের অপেক্ষায়',
            'value' => $stats['pending'],
            'icon' => 'fa-hourglass-half',
            'tone' => 'tone-accent',
        ],
        [
            'key' => 'blocked',
            'label' => 'ব্লকড রেস্টুরেন্ট',
            'value' => $stats['blocked'],
            'icon' => 'fa-ban',
            'tone' => 'tone-primary',
        ],
    ];
@endphp

@section('content')

    <div class="row g-3 mb-3">
        @foreach ($statCards as $stat)
            <div class="col-sm-4">
                <div class="stat-card">
                    <div class="stat-icon {{ $stat['tone'] }}"><i class="fa-solid {{ $stat['icon'] }}"></i></div>
                    <div>
                        <div class="stat-label">{{ $stat['label'] }}</div>
                        <div class="stat-value" data-stat="{{ $stat['key'] }}">{{ $stat['value'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>রেস্টুরেন্টের তালিকা</h2>
                <div class="panel-sub">সব নিবন্ধিত রেস্টুরেন্ট পরিচালনা করুন</div>
            </div>
            <div class="d-flex gap-2">
                <select id="statusFilter" class="form-select form-select-sm" style="width:auto;">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>সক্রিয়</option>
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>পেন্ডিং</option>
                    <option value="blocked" @selected(($filters['status'] ?? '') === 'blocked')>ব্লকড</option>
                    <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>বাতিল</option>
                </select>
                @if(auth('admin')->user()->canAccess('restaurants.create'))<a href="{{ route('admin.restaurants.create') }}" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus me-1"></i> নতুন রেস্টুরেন্ট
                </a>@endif
            </div>
        </div>

        <div class="p-3 border-top border-bottom">
            <div class="d-flex flex-wrap gap-2"><div class="flex-grow-1"><label class="visually-hidden" for="restaurantSearch">রেস্টুরেন্ট খুঁজুন</label><input id="restaurantSearch" class="form-control" maxlength="150" value="{{ $filters['q'] ?? '' }}" placeholder="নাম, ফোন, ইমেইল, মালিক বা ঠিকানা দিয়ে খুঁজুন"></div><button type="button" id="clearRestaurantFilters" class="btn btn-light-soft">ফিল্টার মুছুন</button></div>
            <details class="mt-3"><summary>আলাদা ফিল্টার</summary><div class="row g-3 mt-1">@foreach(['restaurant_name'=>'রেস্টুরেন্টের নাম','phone'=>'ফোন নম্বর','email'=>'ইমেইল','owner_name'=>'মালিকের নাম'] as $key=>$label)<div class="col-sm-6 col-xl-3"><label for="filter-{{ $key }}" class="form-label small">{{ $label }}</label><input id="filter-{{ $key }}" class="form-control" data-restaurant-filter="{{ $key }}" maxlength="{{ $key === 'phone' ? 30 : ($key === 'email' ? 255 : 120) }}" value="{{ $filters[$key] ?? '' }}"></div>@endforeach</div></details>
        </div>
        <div class="panel-body p-0">
            <div class="table-wrapper">
                {{ $dataTable->table() }}
            </div>
        </div>
    </div>

    {{-- ============ বিস্তারিত দেখুন modal ============ --}}
    <div class="modal fade" id="restaurantViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">রেস্টুরেন্টের বিস্তারিত</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="rvLoading" class="text-center text-muted py-5">লোড হচ্ছে...</div>

                    <div id="rvContent" class="d-none">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img id="rvLogo" src="" alt="" width="64" height="64"
                                style="border-radius:12px;object-fit:cover;">
                            <div class="flex-grow-1">
                                <div class="fw-bold fs-5" data-f="name"></div>
                                <div class="text-muted small" data-f="user_name"></div>
                            </div>
                            <span id="rvStatus" class="status-badge"></span>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-3">
                                <div class="border rounded p-2 text-center">
                                    <div class="text-muted small">মোট অর্ডার</div>
                                    <div class="fw-bold" data-f="orders"></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded p-2 text-center">
                                    <div class="text-muted small">মোট বিক্রি</div>
                                    <div class="fw-bold" data-f="sales"></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded p-2 text-center">
                                    <div class="text-muted small">রেটিং</div>
                                    <div class="fw-bold"><i class="fa-solid fa-star" style="color:#e0a31b"></i>
                                        <span data-f="rating"></span>
                                        <small class="text-muted">(<span data-f="rating_count"></span>)</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded p-2 text-center">
                                    <div class="text-muted small">ফলোয়ার</div>
                                    <div class="fw-bold" data-f="followers"></div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3 text-center">
                            <div class="col-3">
                                <div class="text-muted small">সংগৃহীত</div>
                                <div class="fw-semibold" data-f="collected"></div>
                            </div>
                            <div class="col-3">
                                <div class="text-muted small">পিকআপ বাকি</div>
                                <div class="fw-semibold" data-f="upcoming"></div>
                            </div>
                            <div class="col-3">
                                <div class="text-muted small">নেয়নি</div>
                                <div class="fw-semibold" data-f="no_show"></div>
                            </div>
                            <div class="col-3">
                                <div class="text-muted small">চালু লিস্টিং</div>
                                <div class="fw-semibold"><span data-f="active_listings"></span>/<span
                                        data-f="listings"></span></div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3 small">
                            <div class="col-md-6"><span class="text-muted">মালিক:</span> <span
                                    data-f="owner_name"></span></div>
                            <div class="col-md-6"><span class="text-muted">ধরন:</span> <span data-f="type"></span></div>
                            <div class="col-md-6"><span class="text-muted">ইমেইল:</span> <span data-f="email"></span>
                            </div>
                            <div class="col-md-6"><span class="text-muted">ফোন:</span> <span data-f="phone"></span></div>
                            <div class="col-md-6"><span class="text-muted">খোলার সময়:</span> <span
                                    data-f="hours"></span></div>
                            <div class="col-md-6"><span class="text-muted">পেআউট:</span> <span data-f="payout"></span>
                            </div>
                            <div class="col-md-6"><span class="text-muted">এলাকা:</span> <span data-f="area"></span>
                            </div>
                            <div class="col-md-6"><span class="text-muted">যোগদান:</span> <span data-f="joined"></span>
                            </div>
                            <div class="col-12"><span class="text-muted">ঠিকানা:</span> <span data-f="address"></span>
                            </div>
                            <div class="col-12"><span class="text-muted">বিবরণ:</span> <span data-f="description"></span>
                            </div>
                        </div>

                        <h6 class="mb-2">সাম্প্রতিক অর্ডার</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>কোড</th>
                                        <th>খাবার</th>
                                        <th>পরিমাণ</th>
                                        <th>মোট</th>
                                        <th>স্ট্যাটাস</th>
                                        <th>তারিখ</th>
                                    </tr>
                                </thead>
                                <tbody id="rvRecent"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">বন্ধ করুন</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Confirm modal (approve / reject / block / unblock / delete) ============ --}}
    <div class="modal fade" id="restaurantConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rcTitle">নিশ্চিত করুন</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="rcText"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">না</button>
                    <button type="button" class="btn btn-primary btn-sm" id="rcConfirmBtn">হ্যাঁ</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    {{ $dataTable->scripts() }}

    <script>
        (function() {
            const urls = {
                show: @json(route('admin.restaurants.show', ':id')),
                approve: @json(route('admin.restaurants.approve', ':id')),
                reject: @json(route('admin.restaurants.reject', ':id')),
                toggleBlock: @json(route('admin.restaurants.toggle-block', ':id')),
                destroy: @json(route('admin.restaurants.destroy', ':id')),
            };
            const csrf = @json(csrf_token());
            const url = (key, id) => urls[key].replace(':id', id);
            const table = () => window.LaravelDataTables['restaurantsTable'];

            const toast = (msg, isError = false) => {
                if (window.FSM && typeof FSM.toast === 'function') {
                    FSM.toast(msg, isError ? 'error' : undefined);
                } else {
                    alert(msg);
                }
            };

            const errMsg = (xhr) => (xhr.responseJSON && xhr.responseJSON.message) ||
                'কিছু একটা সমস্যা হয়েছে, আবার চেষ্টা করুন।';

            const refreshStats = (stats) => {
                if (!stats) return;
                Object.keys(stats).forEach(k => $('[data-stat="' + k + '"]').text(stats[k]));
            };

            // ---- Status filter ----
            $('#statusFilter').on('change', () => table().ajax.reload());
            let restaurantFilterTimer;
            $('#restaurantSearch, [data-restaurant-filter]').on('input', function(){ clearTimeout(restaurantFilterTimer); restaurantFilterTimer=setTimeout(()=>table().ajax.reload(),300); });
            $('#clearRestaurantFilters').on('click', function(){clearTimeout(restaurantFilterTimer);$('#restaurantSearch, [data-restaurant-filter], #statusFilter').val('');table().ajax.reload();});

            // ---- View modal ----
            const viewModal = new bootstrap.Modal('#restaurantViewModal');

            function openView(id) {
                $('#rvContent').addClass('d-none');
                $('#rvLoading').removeClass('d-none').text('লোড হচ্ছে...');
                viewModal.show();

                $.getJSON(url('show', id))
                    .done(function(d) {
                        $('#restaurantViewModal [data-f]').each(function() {
                            const k = $(this).data('f');
                            $(this).text(d[k] ?? '—');
                        });

                        $('#rvLogo').attr('src', d.logo).attr('alt', d.name);
                        $('#rvStatus').attr('class', 'status-badge ' + d.status_class).text(d.status_label);

                        const $body = $('#rvRecent').empty();
                        if (!d.recent.length) {
                            $body.append(
                                '<tr><td colspan="6" class="text-center text-muted py-3">কোনো অর্ডার নেই</td></tr>'
                            );
                        } else {
                            d.recent.forEach(o => {
                                const $tr = $('<tr>');
                                [o.code, o.food, o.quantity, o.subtotal, o.status, o.date]
                                .forEach(v => $tr.append($('<td>').text(v ?? '—')));
                                $body.append($tr);
                            });
                        }

                        $('#rvLoading').addClass('d-none');
                        $('#rvContent').removeClass('d-none');
                    })
                    .fail(function(xhr) {
                        $('#rvLoading').text(errMsg(xhr));
                    });
            }

            // ---- Confirm modal ----
            const confirmModal = new bootstrap.Modal('#restaurantConfirmModal');
            let pending = null;

            const actions = {
                approve: {
                    title: 'অনুমোদন করুন',
                    text: n => '"' + n + '" কে অনুমোদন করবেন?',
                    method: 'POST',
                    route: 'approve',
                    btn: 'btn-success'
                },
                reject: {
                    title: 'আবেদন বাতিল করুন',
                    text: n => '"' + n + '" এর আবেদন বাতিল করবেন?',
                    method: 'POST',
                    route: 'reject',
                    btn: 'btn-danger'
                },
                block: {
                    title: 'ব্লক করুন',
                    text: n => '"' + n + '" কে ব্লক করবেন? ব্লক করলে তার খাবার ও দোকান কাস্টমারদের কাছে দেখাবে না।',
                    method: 'POST',
                    route: 'toggleBlock',
                    btn: 'btn-danger'
                },
                unblock: {
                    title: 'আনব্লক করুন',
                    text: n => '"' + n + '" কে আনব্লক করবেন?',
                    method: 'POST',
                    route: 'toggleBlock',
                    btn: 'btn-success'
                },
                delete: {
                    title: 'মুছে ফেলুন',
                    text: n => '"' + n + '" কে মুছে ফেলবেন? এটি আর ফেরানো সহজ হবে না।',
                    method: 'DELETE',
                    route: 'destroy',
                    btn: 'btn-danger'
                },
            };

            $(document).on('click', '#restaurantsTable [data-action]', function(e) {
                e.preventDefault();

                const action = $(this).data('action');
                const id = $(this).data('id');
                const name = $(this).data('name') || '';

                if (action === 'view') {
                    openView(id);
                    return;
                }

                const cfg = actions[action];
                if (!cfg) return;

                pending = {
                    cfg,
                    id
                };
                $('#rcTitle').text(cfg.title);
                $('#rcText').text(cfg.text(name));
                $('#rcConfirmBtn')
                    .removeClass('btn-primary btn-success btn-danger')
                    .addClass(cfg.btn)
                    .prop('disabled', false);
                confirmModal.show();
            });

            $('#rcConfirmBtn').on('click', function() {
                if (!pending) return;

                const {
                    cfg,
                    id
                } = pending;
                const $btn = $(this).prop('disabled', true);

                $.ajax({
                        url: url(cfg.route, id),
                        method: 'POST',
                        data: {
                            _token: csrf,
                            _method: cfg.method
                        },
                        dataType: 'json',
                    })
                    .done(function(res) {
                        confirmModal.hide();
                        toast(res.message);
                        refreshStats(res.stats);
                        table().ajax.reload(null, false); // current page-ei thakbe
                    })
                    .fail(function(xhr) {
                        confirmModal.hide();
                        toast(errMsg(xhr), true);
                    })
                    .always(function() {
                        $btn.prop('disabled', false);
                        pending = null;
                    });
            });
        })();
    </script>
@endpush
