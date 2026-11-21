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
                        <div class="stat-value">{{ $stats[$stat['key']] }}</div>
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

                <input type="date" id="dateFrom" class="form-control form-control-sm" style="width:auto;"
                    title="শুরুর তারিখ">
                <input type="date" id="dateTo" class="form-control form-control-sm" style="width:auto;"
                    title="শেষের তারিখ">

                <select id="statusFilter" class="form-select form-select-sm" style="width:auto;">
                    <option value="">সব অর্ডার</option>
                    <option value="upcoming">পিকআপ বাকি</option>
                    <option value="collected">পিকআপ সম্পন্ন</option>
                    <option value="no_show">মিস পিকআপ</option>
                    <option value="refund_due">রিফান্ড বাকি</option>
                    <option value="incomplete">পেমেন্ট অসম্পূর্ণ</option>
                </select>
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

@endsection

@push('scripts')
    {{ $dataTable->scripts() }}

    <script>
        (function() {
            const base = `{{ url('admin/orders') }}`;
            const table = () => $('#ordersTable').DataTable();
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

            // ---- search (debounced) + filters ----
            let t;
            $('#orderSearch').on('input', function() {
                clearTimeout(t);
                const v = this.value;
                t = setTimeout(() => table().search(v).draw(), 350);
            });
            $('#statusFilter, #dateFrom, #dateTo').on('change', () => table().ajax.reload());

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

                const gateway = d.gateway ? `
                    <h6 class="mt-3 mb-2">গেটওয়ে (SSLCommerz)</h6>
                    ${info('পরিমাণ / স্ট্যাটাস', esc(d.gateway.amount) + ' · ' + esc(d.gateway.status))}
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
        })();
    </script>
@endpush
