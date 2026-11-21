@extends('admin.layouts.app')

@section('page_title', 'কাস্টমার ম্যানেজমেন্ট')

@php
    $statCards = [
        ['key' => 'total', 'label' => 'মোট কাস্টমার', 'icon' => 'fa-users', 'tone' => 'tone-primary'],
        ['key' => 'active', 'label' => 'সক্রিয় কাস্টমার', 'icon' => 'fa-user-check', 'tone' => 'tone-success'],
        ['key' => 'new_month', 'label' => 'এই মাসে নতুন', 'icon' => 'fa-user-plus', 'tone' => 'tone-info'],
        ['key' => 'blocked', 'label' => 'ব্লকড কাস্টমার', 'icon' => 'fa-user-slash', 'tone' => 'tone-accent'],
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
                <h2>কাস্টমারের তালিকা</h2>
                <div class="panel-sub">সব নিবন্ধিত কাস্টমার দেখুন ও পরিচালনা করুন</div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <input type="search" id="customerSearch" class="form-control form-control-sm" style="width:220px;"
                    placeholder="নাম, ইমেইল বা ফোন দিয়ে খুঁজুন">
                <select id="statusFilter" class="form-select form-select-sm" style="width:auto;">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="active">সক্রিয়</option>
                    <option value="blocked">ব্লকড</option>
                </select>
            </div>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                {{ $dataTable->table() }}
            </div>
        </div>
    </div>

    {{-- Customer details --}}
    <div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">কাস্টমারের বিস্তারিত</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="customerModalBody">
                    <div class="text-center py-4 text-muted-soft">লোড হচ্ছে...</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirm (block / unblock / delete) --}}
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmTitle">নিশ্চিত করুন</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="confirmText"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">না</button>
                    <button type="button" class="btn btn-primary" id="confirmBtn">হ্যাঁ, নিশ্চিত</button>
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
            const urls = {
                show: id => `{{ url('admin/customers') }}/${id}`,
                toggle: id => `{{ url('admin/customers') }}/${id}/toggle-block`,
                destroy: id => `{{ url('admin/customers') }}/${id}`,
            };
            const table = () => $('#customersTable').DataTable();
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const toast = msg => (window.FSM && FSM.toast) ? FSM.toast(msg) : alert(msg);

            // ---- search (debounced) + status filter ----
            let t;
            $('#customerSearch').on('input', function() {
                clearTimeout(t);
                const v = this.value;
                t = setTimeout(() => table().search(v).draw(), 350);
            });
            $('#statusFilter').on('change', () => table().ajax.reload());

            function updateStats(stats) {
                if (!stats) return;
                Object.keys(stats).forEach(k => $(`[data-stat="${k}"]`).text(stats[k]));
            }

            function request(method, url) {
                return $.ajax({
                    url,
                    method: 'POST',
                    data: {
                        _token: csrf,
                        _method: method
                    }
                });
            }

            // ---- details modal ----
            function renderDetails(d) {
                const badge = d.blocked ?
                    '<span class="status-badge status-danger">ব্লকড</span>' :
                    '<span class="status-badge status-success">সক্রিয়</span>';

                const info = (label, value) =>
                    `<div class="col-sm-6"><div class="text-muted-soft small">${label}</div><div class="fw-semibold">${value}</div></div>`;

                const box = (label, value) =>
                    `<div class="col-6 col-md-3"><div class="stat-card"><div><div class="stat-label">${label}</div><div class="stat-value">${value}</div></div></div></div>`;

                const rows = d.recent.length ?
                    d.recent.map(o => `
                        <tr>
                            <td>${esc(o.code)}</td>
                            <td>${esc(o.food)} × ${o.quantity}</td>
                            <td>${esc(o.restaurant)}</td>
                            <td>${esc(o.subtotal)}</td>
                            <td>${esc(o.status)}</td>
                            <td>${esc(o.date)}</td>
                        </tr>`).join('') :
                    '<tr><td colspan="6" class="text-center text-muted-soft py-3">এখনো কোনো অর্ডার নেই</td></tr>';

                return `
                    <div class="entity-cell mb-3">
                        <img class="customer-avatar" src="{{ asset('assets/images/avater.png') }}" alt="">
                        <div>
                            <div class="cell-title fw-bold" >${esc(d.name)} ${badge}</div>
                            <div class="cell-sub">@${esc(d.user_name)}</div>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        ${info('ইমেইল', esc(d.email))}
                        ${info('ফোন নম্বর', esc(d.phone))}
                        ${info('যোগদানের তারিখ', esc(d.joined))}
                        ${info('বর্তমান লোকেশন', esc(d.location))}
                    </div>
                    <div class="row g-3 mb-3">
                        ${box('মোট অর্ডার', d.orders)}
                        ${box('মোট খরচ', esc(d.spent))}
                        ${box('সংগৃহীত', d.collected)}
                        ${box('নেয়নি', d.no_show)}
                    </div>
                    <div class="text-muted-soft small mb-2">পিকআপ বাকি: ${d.upcoming} · ফলো করছেন: ${d.following}টি দোকান</div>
                    <h6 class="mt-3 mb-2">সাম্প্রতিক ৫টি অর্ডার</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>কোড</th><th>খাবার</th><th>দোকান</th><th>মোট</th><th>অবস্থা</th><th>তারিখ</th></tr></thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>`;
            }

            // ---- confirm modal ----
            const confirmModal = new bootstrap.Modal('#confirmModal');
            let pending = null;

            function ask(title, text, btnClass, onYes) {
                $('#confirmTitle').text(title);
                $('#confirmText').text(text);
                $('#confirmBtn').attr('class', 'btn ' + btnClass);
                pending = onYes;
                confirmModal.show();
            }

            $('#confirmBtn').on('click', function() {
                if (!pending) return;
                const btn = $(this).prop('disabled', true);
                pending().always(() => btn.prop('disabled', false));
            });

            function run(req) {
                return req
                    .done(res => {
                        confirmModal.hide();
                        toast(res.message);
                        updateStats(res.stats);
                        table().ajax.reload(null, false);
                    })
                    .fail(xhr => {
                        confirmModal.hide();
                        toast(xhr.responseJSON?.message || 'কিছু একটা সমস্যা হয়েছে, আবার চেষ্টা করুন।');
                    });
            }

            // ---- row actions ----
            $(document).on('click', '#customersTable [data-action]', function(e) {
                e.preventDefault();
                const {
                    action,
                    id,
                    name
                } = $(this).data();

                if (action === 'view') {
                    $('#customerModalBody').html(
                        '<div class="text-center py-4 text-muted-soft">লোড হচ্ছে...</div>');
                    bootstrap.Modal.getOrCreateInstance('#customerModal').show();
                    $.getJSON(urls.show(id))
                        .done(d => $('#customerModalBody').html(renderDetails(d)))
                        .fail(() => $('#customerModalBody').html(
                            '<div class="text-center py-4 text-danger">তথ্য লোড করা যায়নি।</div>'));
                    return;
                }

                if (action === 'block') {
                    ask('কাস্টমার ব্লক করুন', `"${name}" কে ব্লক করলে তিনি আর লগইন বা অর্ডার করতে পারবেন না।`,
                        'btn-primary', () => run(request('POST', urls.toggle(id))));
                } else if (action === 'unblock') {
                    ask('কাস্টমার আনব্লক করুন', `"${name}" কে আনব্লক করা হবে।`,
                        'btn-success', () => run(request('POST', urls.toggle(id))));
                } else if (action === 'delete') {
                    ask('কাস্টমার মুছে ফেলুন', `"${name}" কে মুছে ফেলা হবে। এটা আর ফেরানো যাবে না।`,
                        'btn-primary', () => run(request('DELETE', urls.destroy(id))));
                }
            });
        })();
    </script>
@endpush
