@extends('admin.layouts.app')

@section('title', 'অর্ডার')
@section('page_title', 'অর্ডার')

@php
    $statCards = [
        ['key' => 'total', 'label' => 'মোট অর্ডার', 'icon' => 'fa-receipt', 'tone' => 'tone-primary'],
        ['key' => 'ongoing', 'label' => 'চলমান (পিকআপ বাকি)', 'icon' => 'fa-spinner', 'tone' => 'tone-accent'],
        ['key' => 'collected', 'label' => 'পিকআপ সম্পন্ন', 'icon' => 'fa-circle-check', 'tone' => 'tone-success'],
        [
            'key' => 'no_show',
            'label' => 'মিস পিকআপ (নন-রিফান্ডেবল)',
            'icon' => 'fa-circle-xmark',
            'tone' => 'tone-info',
        ],
        ['key' => 'refund_due', 'label' => 'রিফান্ড বাকি', 'icon' => 'fa-rotate-left', 'tone' => 'tone-primary'],
    ];
@endphp

@section('content')

    <div class="row g-3 mb-3">
        @foreach ($statCards as $stat)
            <div class="col-sm-6 col-xl">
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
                <h2>অর্ডারের তালিকা</h2>
                <div class="panel-sub">সব অর্ডারের সার্বিক তথ্য</div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <input type="search" id="orderSearch" class="form-control form-control-sm" style="width:230px;"
                    placeholder="অর্ডার নং, কোড, কাস্টমার বা দোকান">

                {{-- visible = dd-mm-yyyy datepicker, hidden = Y-m-d (server-e ei value jay) --}}
                <input type="text" id="dateFromView" class="form-control form-control-sm" style="width:130px;"
                    placeholder="শুরুর তারিখ" autocomplete="off">
                <input type="hidden" id="dateFrom">
                <input type="text" id="dateToView" class="form-control form-control-sm" style="width:130px;"
                    placeholder="শেষের তারিখ" autocomplete="off">
                <input type="hidden" id="dateTo">

                <select id="statusFilter" class="form-select form-select-sm" style="width:auto;">
                    <option value="">সব অর্ডার</option>
                    <option value="upcoming">পিকআপ বাকি</option>
                    <option value="collected">পিকআপ সম্পন্ন</option>
                    <option value="no_show">মিস পিকআপ</option>
                    <option value="refund_due">রিফান্ড বাকি</option>
                    <option value="refunded">রিফান্ড সম্পন্ন</option>
                    <option value="incomplete">পেমেন্ট অসম্পূর্ণ</option>
                </select>

                <button type="button" id="clearFilters" class="btn btn-light-soft btn-sm d-none">
                    <i class="fa-solid fa-xmark me-1"></i> ক্লিয়ার
                </button>
            </div>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                {{ $dataTable->table() }}
            </div>
        </div>
    </div>

    {{-- Order Detail Modal --}}
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderModalTitle">অর্ডার বিস্তারিত</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="orderModalBody">
                    <div class="text-center py-4 text-muted-soft">লোড হচ্ছে...</div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light-soft" data-bs-dismiss="modal">বন্ধ করুন</button>
                    <a href="#" target="_blank" rel="noopener" class="btn btn-primary d-none" id="orderInvoiceBtn">
                        <i class="fa-solid fa-print me-1"></i> ইনভয়েস প্রিন্ট
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Refund (tick) modal --}}
    <div class="modal fade" id="refundModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">রিফান্ড সম্পন্ন করুন</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted-soft small mb-3" id="refundInfo"></p>

                    <div class="mb-3">
                        <label class="form-label" for="refundReference">রেফারেন্স / ট্রানজেকশন আইডি <span
                                class="text-danger">*</span></label>
                        <input type="text" id="refundReference" class="form-control" maxlength="100"
                            placeholder="যেমন: bKash TrxID বা ব্যাংক রেফারেন্স" autocomplete="off">
                    </div>

                    <div class="mb-2">
                        <label class="form-label" for="refundDateView">রিফান্ডের তারিখ <span
                                class="text-danger">*</span></label>
                        <input type="text" id="refundDateView" class="form-control" readonly autocomplete="off"
                            style="cursor:pointer;background-color:#fff">
                        <input type="hidden" id="refundDate">
                    </div>

                    <div class="text-danger small d-none" id="refundError"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">বাতিল</button>
                    <button type="button" class="btn btn-success" id="refundSaveBtn">
                        <i class="fa-solid fa-check me-1"></i> রিফান্ড সম্পন্ন
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('styles')
    <style>
        .ui-datepicker {
            z-index: 2000 !important;
        }
    </style>
@endpush

@push('scripts')
    {{ $dataTable->scripts() }}

    <script>
        (function() {
            const base = `{{ url('admin/orders') }}`;
            const table = () => $('#ordersTable').DataTable();
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const csrf = '{{ csrf_token() }}';
            const toast = msg => (window.FSM && FSM.toast) ? FSM.toast(msg) : alert(msg);

            function updateStats(stats) {
                if (!stats) return;
                Object.keys(stats).forEach(k => $(`[data-stat="${k}"]`).text(stats[k]));
            }

            const $clear = $('#clearFilters');

            // kono filter active thakle-i Clear button dekhabe
            function hasFilters() {
                return $('#orderSearch').val().trim() !== '' ||
                    $('#statusFilter').val() !== '' ||
                    $('#dateFrom').val() !== '' ||
                    $('#dateTo').val() !== '';
            }

            function refreshClear() {
                $clear.toggleClass('d-none', !hasFilters());
            }

            // ---- search (debounced) + status filter ----
            let t;
            $('#orderSearch').on('input', function() {
                clearTimeout(t);
                const v = this.value;
                refreshClear();
                t = setTimeout(() => table().search(v).draw(), 350);
            });

            $('#statusFilter').on('change', () => {
                refreshClear();
                table().ajax.reload();
            });

            // ---- datepicker (jQuery UI) ----
            function initDatepickers() {
                const common = {
                    dateFormat: 'dd-mm-yy',
                    changeMonth: true,
                    changeYear: true,
                    maxDate: 0, // order-er tarikh bhobisshote hoy na
                    // pick korle nijer 'change' handler-i kaj korbe
                    onSelect: function() {
                        $(this).trigger('change');
                    }
                };

                $('#dateFromView').datepicker(common);
                $('#dateToView').datepicker(common);

                // pick kora ba hate lekha/muchha — dutoi ekhane
                $('#dateFromView, #dateToView').on('change', function() {
                    const isFrom = this.id === 'dateFromView';
                    const $hidden = $(isFrom ? '#dateFrom' : '#dateTo');
                    const $other = $(isFrom ? '#dateToView' : '#dateFromView');
                    const typed = this.value.trim();
                    let iso = '';

                    if (typed) {
                        try {
                            iso = $.datepicker.formatDate('yy-mm-dd', $.datepicker.parseDate('dd-mm-yy',
                                typed));
                        } catch (e) {
                            this.value = ''; // bhul format, muche dao
                        }
                    }

                    $hidden.val(iso);

                    // "from" "to"-er porer hote parbe na, ar ulto
                    if (isFrom) {
                        $other.datepicker('option', 'minDate', iso ? typed : null);
                    } else {
                        $other.datepicker('option', 'maxDate', iso ? typed : 0);
                    }

                    refreshClear();
                    table().ajax.reload();
                });
            }

            // layout-e jQuery UI JS na thakle nijei load kore nibe
            function initRefundDatepicker() {
                // month/year dropdown nai: Bootstrap modal-er focus-trap select-e atkay
                $('#refundDateView').datepicker({
                    dateFormat: 'dd-mm-yy',
                    maxDate: 0,
                    onSelect: function(text) {
                        $('#refundDate').val($.datepicker.formatDate('yy-mm-dd', $.datepicker.parseDate(
                            'dd-mm-yy', text)));
                    }
                });
            }

            function initAllDatepickers() {
                initDatepickers();
                initRefundDatepicker();
            }

            if ($.fn.datepicker) {
                initAllDatepickers();
            } else {
                $.getScript('https://code.jquery.com/ui/1.13.2/jquery-ui.min.js', initAllDatepickers);
            }

            // ---- sob filter clear ----
            $clear.on('click', function() {
                $('#orderSearch').val('');
                $('#statusFilter').val('');
                $('#dateFrom, #dateTo').val('');

                if ($.fn.datepicker) {
                    $('#dateFromView, #dateToView').val('')
                        .datepicker('option', {
                            minDate: null,
                            maxDate: 0
                        });
                } else {
                    $('#dateFromView, #dateToView').val('');
                }

                refreshClear();
                table().search('').ajax.reload();
            });

            // ---- details ----
            function renderDetails(d) {
                const info = (label, value) =>
                    `<div class="mb-2"><div class="text-muted-soft small">${label}</div><div class="fw-semibold">${value}</div></div>`;

                const line = (label, value, strong) =>
                    `<div class="d-flex justify-content-between py-1 ${strong ? 'fw-bold border-top mt-1 pt-2' : ''}"><span>${label}</span><span>${value}</span></div>`;

                const timeline = d.timeline.map(s => `
                    <li class="${s.done ? 'done' : ''}">
                        <div class="tl-title">${esc(s.title)}</div>
                        ${s.time ? `<div class="tl-time">${esc(s.time)}</div>` : ''}
                    </li>`).join('');

                const refund = d.refund.applicable ?
                    `
                    <h6 class="mt-3 mb-2">রিফান্ড
                        <span class="status-badge ${d.refund.done ? 'status-success' : 'status-danger'}">${d.refund.done ? '<i class="fa-solid fa-check me-1"></i>সম্পন্ন' : 'বাকি'}</span></h6>
                    ${info('রিফান্ডের পরিমাণ', esc(d.refund.amount))}
                    ${d.refund.done ? info('রিফান্ডের তারিখ', esc(d.refund.date)) + info('রেফারেন্স', esc(d.refund.reference)) : ''}` :
                    '';

                const gateway = d.gateway ? `
                    <h6 class="mt-3 mb-2">গেটওয়ে (SSLCommerz)</h6>
                    ${info('পরিমাণ / স্ট্যাটাস', esc(d.gateway.amount) + ' · ' + esc(d.gateway.status))}
                    ${info('Gateway থেকে প্রাপ্য', esc(d.gateway.store_amount))}
                    ${info('Gateway charge (কোম্পানি বহন করবে)', esc(d.gateway.charge))}
                    ${info('ঝুঁকি যাচাই', esc(d.gateway.risk))}
                    ${info('মাধ্যম', esc(d.gateway.card_type))}
                    ${info('ব্যাংক ট্রানজেকশন আইডি', esc(d.gateway.bank_tran_id))}
                    ${info('সোর্স', esc(d.gateway.source))}` : '';

                return `
                    <div class="entity-cell mb-3">
                        <img class="food-thumb" style="width:64px;height:64px" src="${esc(d.image)}" alt="">
                        <div>
                            <div class="cell-title">${esc(d.food)} × ${d.quantity}
                                <span class="status-badge ${esc(d.status.badge)}">${esc(d.status.label)}</span></div>
                            <div class="cell-sub">পিকআপ কোড: <strong>${esc(d.code)}</strong> · ${esc(d.pickup)}</div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="mb-2">কাস্টমার তথ্য</h6>
                            <p class="mb-1 cell-title">${esc(d.customer.name)}</p>
                            <p class="mb-1 cell-sub">${esc(d.customer.email)}</p>
                            <p class="mb-1 cell-sub">${esc(d.customer.phone)}</p>
                            <p class="mb-3 cell-sub">${esc(d.customer.location)}</p>

                            <h6 class="mb-2">রেস্টুরেন্ট</h6>
                            <p class="mb-1 cell-title">${esc(d.restaurant.name)}</p>
                            <p class="mb-1 cell-sub">${esc(d.restaurant.phone)}</p>
                            <p class="mb-3 cell-sub">${esc(d.restaurant.address)}</p>

                            <h6 class="mb-2">অর্ডার অগ্রগতি</h6>
                            <ul class="order-timeline">${timeline}</ul>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-2">হিসাব</h6>
                            ${line('একক মূল্য', esc(d.unit_price))}
                            ${line('মোট মূল্য', esc(d.subtotal))}
                            ${line(`অগ্রিম (${d.advance_percent}%)`, esc(d.advance))}
                            ${line('পিকআপে বাকি', esc(d.due), true)}

                            <h6 class="mt-3 mb-2">পেমেন্ট
                                <span class="status-badge ${esc(d.payment.badge)}">${esc(d.payment.label)}</span></h6>
                            ${info('পেমেন্ট মাধ্যম', esc(d.payment.method))}
                            ${info('ট্রানজেকশন আইডি', esc(d.payment.tran_id))}
                            ${info('পরিশোধের সময়', esc(d.payment.paid_at))}
                            ${gateway}
                            ${refund}
                        </div>
                    </div>`;
            }

            $(document).on('click', '#ordersTable [data-action="view"]', function(e) {
                e.preventDefault();
                const id = $(this).data('id');

                $('#orderModalTitle').text('অর্ডার বিস্তারিত — #' + id);
                $('#orderModalBody').html('<div class="text-center py-4 text-muted-soft">লোড হচ্ছে...</div>');
                $('#orderInvoiceBtn').addClass('d-none');
                bootstrap.Modal.getOrCreateInstance('#orderDetailModal').show();

                $.getJSON(`${base}/${id}`)
                    .done(d => {
                        $('#orderModalBody').html(renderDetails(d));
                        if (d.invoice_url) {
                            $('#orderInvoiceBtn').attr('href', d.invoice_url).removeClass('d-none');
                        }
                    })
                    .fail(() => $('#orderModalBody').html(
                        '<div class="text-center py-4 text-danger">তথ্য লোড করা যায়নি।</div>'));
            });

            // ---- refund (tick) ----
            const refundModal = new bootstrap.Modal('#refundModal');
            let refundOrderId = null;

            $(document).on('click', '#ordersTable [data-action="refund"]', function(e) {
                e.preventDefault();
                const el = $(this);
                refundOrderId = el.data('id');

                $('#refundInfo').text(
                    `অর্ডার #${refundOrderId} · ${el.data('customer') || 'কাস্টমার'} · ফেরত দিতে হবে ${el.data('amount')}`
                );
                $('#refundReference').val('');
                $('#refundError').addClass('d-none').text('');

                const today = new Date();
                $('#refundDate').val($.datepicker.formatDate('yy-mm-dd', today));
                $('#refundDateView').datepicker('option', 'minDate', el.data('paid') ?
                    $.datepicker.parseDate('yy-mm-dd', String(el.data('paid'))) : null);
                $('#refundDateView').datepicker('setDate', today);

                refundModal.show();
            });

            $('#refundSaveBtn').on('click', function() {
                const btn = $(this).prop('disabled', true);

                $.ajax({
                        url: `${base}/${refundOrderId}/refund`,
                        method: 'POST',
                        data: {
                            _token: csrf,
                            reference: $('#refundReference').val(),
                            refunded_on: $('#refundDate').val()
                        }
                    })
                    .done(res => {
                        refundModal.hide();
                        toast(res.message);
                        updateStats(res.stats);
                        table().ajax.reload(null, false);
                    })
                    .fail(xhr => {
                        const errs = xhr.responseJSON?.errors;
                        const msg = errs ? Object.values(errs)[0][0] :
                            (xhr.responseJSON?.message || 'কিছু একটা সমস্যা হয়েছে, আবার চেষ্টা করুন।');
                        $('#refundError').text(msg).removeClass('d-none');
                    })
                    .always(() => btn.prop('disabled', false));
            });

            // bhul tick dile tule newa
            $(document).on('click', '#ordersTable [data-action="unrefund"]', function(e) {
                e.preventDefault();
                const id = $(this).data('id');

                Swal.fire({
                    icon: 'warning',
                    title: 'রিফান্ড চিহ্ন তুলে নেবেন?',
                    text: `অর্ডার #${id}-এর রেফারেন্স ও তারিখ মুছে যাবে এবং আবার "রিফান্ড বাকি" হবে।`,
                    showCancelButton: true,
                    confirmButtonText: 'হ্যাঁ, তুলে নিন',
                    cancelButtonText: 'না'
                }).then(r => {
                    if (!r.isConfirmed) return;

                    $.ajax({
                            url: `${base}/${id}/refund`,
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
                        .fail(xhr => toast(xhr.responseJSON?.message || 'কিছু একটা সমস্যা হয়েছে।'));
                });
            });
        })();
    </script>
@endpush
