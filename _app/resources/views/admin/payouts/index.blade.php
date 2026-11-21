{{-- resources/views/admin/payouts/index.blade.php
     NOTE: layout naam / section naam apnar restaurants/index.blade.php-er moto kore milie nin --}}
@extends('admin.layouts.app')

@section('title', 'পেআউট')

@section('content')
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">পেআউট</h4>
            <div class="text-muted small">
                সপ্তাহ: শুক্রবার – বৃহস্পতিবার · টাকা দেওয়া: পরের শুক্র/শনিবার ·
                ন্যূনতম পেআউট <strong>৳{{ number_format($minPayout) }}</strong>
                (কম হলে পরের সপ্তাহে যোগ হয়)
            </div>
        </div>

        @if(auth('admin')->user()->canAccess('payouts.generate'))
        <div class="d-flex gap-2">
            <select id="generateWeek" class="form-select form-select-sm">
                @foreach ($weeks as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" id="generateBtn">
                <i class="fa-solid fa-rotate"></i> হিসাব তৈরি করুন
            </button>
        </div>
        @endif
    </div>

    {{-- Stat cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card p-3">
                <div class="text-muted small">পরিশোধ বাকি</div>
                <div class="fs-4 fw-bold" id="statPendingAmount">{{ $stats['pending_amount'] }}</div>
                <div class="small text-muted"><span id="statPendingCount">{{ $stats['pending_count'] }}</span>টি পেআউট</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card p-3">
                <div class="text-muted small">পরের সপ্তাহে জমা (ন্যূনতমের কম)</div>
                <div class="fs-4 fw-bold" id="statCarriedAmount">{{ $stats['carried_amount'] }}</div>
                <div class="small text-muted"><span id="statCarriedCount">{{ $stats['carried_count'] }}</span>টি রেস্টুরেন্ট
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card p-3">
                <div class="text-muted small">এই মাসে পরিশোধ</div>
                <div class="fs-4 fw-bold" id="statPaidMonth">{{ $stats['paid_month'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card p-3">
                <div class="text-muted small">মোট পরিশোধিত</div>
                <div class="fs-4 fw-bold" id="statPaidAmount">{{ $stats['paid_amount'] }}</div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="search" id="searchInput" class="form-control"
                    placeholder="রেস্টুরেন্ট, ফোন, অ্যাকাউন্ট বা রেফারেন্স খুঁজুন…">
            </div>
            <div class="col-md-3">
                <select id="statusFilter" class="form-select">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="pending">পরিশোধ বাকি</option>
                    <option value="paid">পরিশোধিত</option>
                    <option value="carried">পরের সপ্তাহে জমা</option>
                </select>
            </div>
            <div class="col-md-3">
                <select id="weekFilter" class="form-select">
                    <option value="">সব সপ্তাহ</option>
                    @foreach ($weeks as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card p-3">
        <div class="table-responsive">
            {{ $dataTable->table(['class' => 'table align-middle w-100']) }}
        </div>
    </div>

    {{-- ============ View modal ============ --}}
    <div class="modal fade" id="payoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">পেআউট বিস্তারিত</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="payoutModalBody">
                    <div class="text-center text-muted py-4">লোড হচ্ছে…</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Mark-paid modal ============ --}}
    <div class="modal fade" id="payModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">পরিশোধ সম্পন্ন করুন</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 p-3 rounded bg-light">
                        <div class="fw-semibold" id="payName">—</div>
                        <div class="small text-muted" id="payAccount">—</div>
                        <div class="fs-4 fw-bold mt-1" id="payAmount">—</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">রেফারেন্স / ট্রানজেকশন আইডি <span class="text-danger">*</span></label>
                        <input type="text" id="payReference" class="form-control" maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">পরিশোধের তারিখ <span class="text-danger">*</span></label>
                        <input type="date" id="payDate" class="form-control" max="{{ today()->toDateString() }}"
                            value="{{ today()->toDateString() }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">নোট (ঐচ্ছিক)</label>
                        <input type="text" id="payNote" class="form-control" maxlength="255">
                    </div>
                    <div class="text-danger small d-none" id="payError"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">বাতিল</button>
                    <button type="button" class="btn btn-success" id="paySubmit">নিশ্চিত করুন</button>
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
            const base = '{{ url('admin/payouts') }}'; // route prefix onujayi thik korun
            const table = () => $('#payoutsTable').DataTable();
            const payModal = new bootstrap.Modal('#payModal');
            const viewModal = new bootstrap.Modal('#payoutModal');
            let payId = null;

            const notify = (msg, ok = true) => (window.toastr ? (ok ? toastr.success(msg) : toastr.error(msg)) : alert(
                msg));
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            function post(url, data) {
                return $.ajax({
                    url,
                    method: 'POST',
                    data: {
                        _token: csrf,
                        ...data
                    }
                });
            }

            function refreshStats(s) {
                if (!s) return;
                $('#statPendingAmount').text(s.pending_amount);
                $('#statPendingCount').text(s.pending_count);
                $('#statCarriedAmount').text(s.carried_amount);
                $('#statCarriedCount').text(s.carried_count);
                $('#statPaidMonth').text(s.paid_month);
                $('#statPaidAmount').text(s.paid_amount);
            }

            const errMsg = xhr => xhr.responseJSON?.errors ?
                Object.values(xhr.responseJSON.errors)[0][0] :
                (xhr.responseJSON?.message || 'কিছু একটা সমস্যা হয়েছে।');

            // ---- filters ----
            $('#statusFilter, #weekFilter').on('change', () => table().ajax.reload());
            let t;
            $('#searchInput').on('input', function() {
                clearTimeout(t);
                const v = this.value;
                t = setTimeout(() => table().search(v).draw(), 300);
            });

            // ---- row actions ----
            $(document).on('click', '[data-action]', function(e) {
                e.preventDefault();
                const $a = $(this),
                    id = $a.data('id'),
                    action = $a.data('action');

                if (action === 'view') return openView(id);

                if (action === 'pay') {
                    payId = id;
                    $('#payName').text($a.data('name'));
                    $('#payAccount').text($a.data('account') || 'অ্যাকাউন্ট নেই');
                    $('#payAmount').text($a.data('amount'));
                    $('#payReference, #payNote').val('');
                    $('#payError').addClass('d-none');
                    return payModal.show();
                }

                if (action === 'unpay') {
                    if (!confirm('পরিশোধের চিহ্ন তুলে নেবেন?')) return;
                    post(`${base}/${id}/unpaid`)
                        .done(r => {
                            notify(r.message);
                            refreshStats(r.stats);
                            table().ajax.reload(null, false);
                        })
                        .fail(x => notify(errMsg(x), false));
                }
            });

            $('#paySubmit').on('click', function() {
                const $btn = $(this).prop('disabled', true);
                post(`${base}/${payId}/paid`, {
                        reference: $('#payReference').val(),
                        paid_on: $('#payDate').val(),
                        note: $('#payNote').val(),
                    })
                    .done(r => {
                        payModal.hide();
                        notify(r.message);
                        refreshStats(r.stats);
                        table().ajax.reload(null, false);
                    })
                    .fail(x => $('#payError').text(errMsg(x)).removeClass('d-none'))
                    .always(() => $btn.prop('disabled', false));
            });

            // ---- generate ----
            $('#generateBtn').on('click', function() {
                const week = $('#generateWeek').val();
                if (!confirm('এই সপ্তাহের পেআউট হিসাব তৈরি করবেন? (আগে তৈরি হয়ে থাকলে কিছু বদলাবে না)'))
                    return;
                const $b = $(this).prop('disabled', true);
                post(`${base}/generate`, {
                        week
                    })
                    .done(r => {
                        notify(r.message);
                        refreshStats(r.stats);
                        table().ajax.reload(null, false);
                    })
                    .fail(x => notify(errMsg(x), false))
                    .always(() => $b.prop('disabled', false));
            });

            // ---- details modal ----
            function row(label, value) {
                return `<div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">${label}</span><span class="fw-semibold">${value}</span></div>`;
            }

            function openView(id) {
                $('#payoutModalBody').html('<div class="text-center text-muted py-4">লোড হচ্ছে…</div>');
                viewModal.show();

                $.get(`${base}/${id}`).done(d => {
                    let h = `
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                  <div class="fs-5 fw-bold">${esc(d.restaurant.name)}</div>
                  <div class="text-muted small">${esc(d.restaurant.phone)} · ${esc(d.restaurant.email)}</div>
                </div>
                <span class="status-badge ${d.status.badge}">${esc(d.status.label)}</span>
              </div>
              <div class="row g-3">
                <div class="col-md-6">
                  <h6>হিসাব (${esc(d.week.label)})</h6>
                  ${row('মোট অর্ডার', d.orders)}
                  ${row('মোট বিক্রি', d.sales)}
                  ${row('অনলাইন অগ্রিম', d.advance)}
                  ${row('দোকানে নগদ (প্ল্যাটফর্মের বাইরে)', d.cash)}
                  ${row('কমিশন (' + esc(d.commission.percent) + ')', '− ' + d.commission.amount)}
                  ${row('এই সপ্তাহের নেট', d.amount)}
                  ${d.has_carried ? row('আগের সপ্তাহ থেকে যোগ', '+ ' + d.carried_in) : ''}
                  <div class="d-flex justify-content-between py-2 fs-5"><span>পাঠাতে হবে</span><span class="fw-bold">${d.total}</span></div>
                  <div class="small text-muted">ন্যূনতম পেআউট (তৈরির সময়): ${d.minimum}</div>
                  <div class="small text-muted">টাকা দেওয়ার সময়: ${esc(d.week.pay_from)} – ${esc(d.week.pay_to)}</div>
                </div>
                <div class="col-md-6">
                  <h6>পেআউট অ্যাকাউন্ট</h6>
                  ${row('মাধ্যম', esc(d.account.label))}
                  ${row('অ্যাকাউন্ট নম্বর', esc(d.account.number))}
                  ${row('হোল্ডারের নাম', esc(d.account.holder))}
                  ${d.account.bank ? row('ব্যাংক', esc(d.account.bank)) : ''}
                  ${d.account.branch ? row('শাখা', esc(d.account.branch)) : ''}
                  ${d.account.routing ? row('রাউটিং নম্বর', esc(d.account.routing)) : ''}
                </div>
              </div>`;

                    if (d.carried_from.length) {
                        h += '<h6 class="mt-3">যে সপ্তাহগুলোর টাকা যোগ হয়েছে</h6>' +
                            d.carried_from.map(c => row(esc(c.week), c.amount)).join('');
                    }
                    if (d.carried_note) {
                        h += `<div class="alert alert-info mt-3 mb-0">${esc(d.carried_note)}</div>`;
                    }
                    if (d.paid) {
                        h += `<div class="alert alert-success mt-3 mb-0">
                        পরিশোধ হয়েছে: ${esc(d.paid.at)} · রেফ: <strong>${esc(d.paid.reference)}</strong> · অ্যাডমিন: ${esc(d.paid.by)}
                        ${d.paid.note ? '<div class="small mt-1">' + esc(d.paid.note) + '</div>' : ''}
                      </div>`;
                    }

                    $('#payoutModalBody').html(h);
                }).fail(() => $('#payoutModalBody').html(
                    '<div class="text-danger text-center py-4">ডেটা লোড করা যায়নি।</div>'));
            }
        })();
    </script>
@endpush
