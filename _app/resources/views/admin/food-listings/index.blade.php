@extends('admin.layouts.app')

@section('title', 'ফুড লিস্টিং')
@section('page_title', 'ফুড লিস্টিং')

@php
    $statCards = [
        ['key' => 'active', 'label' => 'সক্রিয় লিস্টিং', 'icon' => 'fa-bowl-food', 'tone' => 'tone-success'],
        ['key' => 'sold_out', 'label' => 'স্টক শেষ', 'icon' => 'fa-box-open', 'tone' => 'tone-primary'],
        ['key' => 'avg_discount', 'label' => 'গড় ছাড়', 'icon' => 'fa-tags', 'tone' => 'tone-accent'],
        ['key' => 'expiring', 'label' => 'মেয়াদ শেষ হচ্ছে (২ ঘণ্টা)', 'icon' => 'fa-clock', 'tone' => 'tone-info'],
    ];
@endphp

@section('content')

    <div class="row g-3 mb-3">
        @foreach ($statCards as $stat)
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon {{ $stat['tone'] }}"><i class="fa-solid {{ $stat['icon'] }}"></i></div>
                    <div>
                        <div class="stat-label">{{ $stat['label'] }}</div>
                        <div class="stat-value" data-stat="{{ $stat['key'] }}">{{ $stats[$stat['key']] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>ফুড লিস্টিং</h2>
                <div class="panel-sub">রেস্টুরেন্টগুলোর উদ্বৃত্ত খাবারের তালিকা</div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <input type="search" id="foodSearch" class="form-control form-control-sm" style="width:220px;"
                    placeholder="খাবার বা রেস্টুরেন্ট খুঁজুন">

                <select id="categoryFilter" class="form-select form-select-sm" style="width:auto;">
                    <option value="">সব ক্যাটাগরি</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>

                <select id="statusFilter" class="form-select form-select-sm" style="width:auto;">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="live">লাইভ</option>
                    <option value="low">প্রায় শেষ</option>
                    <option value="sold_out">স্টক শেষ</option>
                    <option value="expired">মেয়াদোত্তীর্ণ</option>
                </select>
            </div>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                {{ $dataTable->table() }}
            </div>
        </div>
    </div>

    {{-- Listing details --}}
    <div class="modal fade" id="foodModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">লিস্টিংয়ের বিস্তারিত</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="foodModalBody">
                    <div class="text-center py-4 text-muted-soft">লোড হচ্ছে...</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirm delete --}}
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">লিস্টিংটি সরিয়ে ফেলবেন?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="confirmText"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">না</button>
                    <button type="button" class="btn btn-primary" id="confirmBtn">হ্যাঁ, সরিয়ে ফেলুন</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    {{ $dataTable->scripts() }}

    <script>
        (function() {
            const csrf = '{{ csrf_token() }}';
            const base = `{{ url('admin/food-listings') }}`;
            const table = () => $('#foodTable').DataTable();
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const toast = msg => (window.FSM && FSM.toast) ? FSM.toast(msg) : alert(msg);

            // ---- search (debounced) + filters ----
            let t;
            $('#foodSearch').on('input', function() {
                clearTimeout(t);
                const v = this.value;
                t = setTimeout(() => table().search(v).draw(), 350);
            });
            $('#categoryFilter, #statusFilter').on('change', () => table().ajax.reload());

            function updateStats(stats) {
                if (!stats) return;
                Object.keys(stats).forEach(k => $(`[data-stat="${k}"]`).text(stats[k]));
            }

            // ---- details ----
            function renderDetails(d) {
                const info = (label, value) =>
                    `<div class="col-sm-6"><div class="text-muted-soft small">${label}</div><div class="fw-semibold">${value}</div></div>`;
                const box = (label, value) =>
                    `<div class="col-6 col-md-3"><div class="stat-card"><div><div class="stat-label">${label}</div><div class="stat-value">${value}</div></div></div></div>`;

                return `
                    <div class="entity-cell mb-3">
                        <img class="food-thumb" style="width:72px;height:72px" src="${esc(d.image)}" alt="">
                        <div>
                            <div class="cell-title">${esc(d.name)}
                                <span class="status-badge ${esc(d.status.badge)}">${esc(d.status.label)}</span></div>
                            <div class="cell-sub">
                                <span class="price-old">${esc(d.price_old)}</span>
                                <strong>${esc(d.price)}</strong>
                                ${d.discount > 0 ? `<span class="discount-tag">${d.discount}% ছাড়</span>` : ''}
                            </div>
                        </div>
                    </div>
                    <p class="mb-3">${esc(d.description)}</p>
                    <div class="row g-3 mb-3">
                        ${info('রেস্টুরেন্ট', esc(d.restaurant) + (d.restaurant_username ? ` <span class="text-muted-soft">@${esc(d.restaurant_username)}</span>` : ''))}
                        ${info('রেস্টুরেন্টের ফোন', esc(d.restaurant_phone))}
                        ${info('ক্যাটাগরি', esc(d.category))}
                        ${info('প্রতি আইটেমের পরিমাণ', esc(d.unit))}
                        ${info('পিকআপ সময়', esc(d.pickup))}
                        ${info('পিকআপ ঠিকানা', esc(d.pickup_address))}
                        ${info('স্টক (বাকি / মোট)', d.remaining + ' / ' + d.quantity)}
                        ${info('তৈরি হয়েছে', esc(d.created))}
                    </div>
                    <h6 class="mb-2">অর্ডারের হিসাব</h6>
                    <div class="row g-3">
                        ${box('পেইড অর্ডার', d.orders.total)}
                        ${box('বিক্রি (পরিমাণ)', d.orders.qty)}
                        ${box('অগ্রিম আদায়', esc(d.orders.advance))}
                        ${box('পিকআপ বাকি', d.orders.upcoming)}
                        ${box('সংগৃহীত', d.orders.collected)}
                        ${box('নেয়নি', d.orders.no_show)}
                    </div>`;
            }

            // ---- confirm delete ----
            const confirmModal = new bootstrap.Modal('#confirmModal');
            let pendingId = null;

            $('#confirmBtn').on('click', function() {
                if (!pendingId) return;
                const btn = $(this).prop('disabled', true);

                $.ajax({
                        url: `${base}/${pendingId}`,
                        method: 'POST',
                        data: {
                            _token: csrf,
                            _method: 'DELETE'
                        }
                    })
                    .done(res => {
                        toast(res.message);
                        updateStats(res.stats);
                        table().ajax.reload(null, false);
                    })
                    .fail(xhr => toast(xhr.responseJSON?.message ||
                        'কিছু একটা সমস্যা হয়েছে, আবার চেষ্টা করুন।'))
                    .always(() => {
                        btn.prop('disabled', false);
                        confirmModal.hide();
                    });
            });

            // ---- row actions ----
            $(document).on('click', '#foodTable [data-action]', function(e) {
                e.preventDefault();
                const {
                    action,
                    id,
                    name
                } = $(this).data();

                if (action === 'view') {
                    $('#foodModalBody').html(
                        '<div class="text-center py-4 text-muted-soft">লোড হচ্ছে...</div>');
                    bootstrap.Modal.getOrCreateInstance('#foodModal').show();
                    $.getJSON(`${base}/${id}`)
                        .done(d => $('#foodModalBody').html(renderDetails(d)))
                        .fail(() => $('#foodModalBody').html(
                            '<div class="text-center py-4 text-danger">তথ্য লোড করা যায়নি।</div>'));
                } else if (action === 'delete') {
                    pendingId = id;
                    $('#confirmText').text(
                        `"${name}" লিস্টিংটি সরিয়ে ফেলা হবে এবং কাস্টমাররা আর এটি দেখতে পাবে না।`);
                    confirmModal.show();
                }
            });
        })();
    </script>
@endpush
