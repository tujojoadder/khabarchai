@extends('admin.layouts.app')

@section('title', 'অর্ডার')
@section('page_title', 'অর্ডার')

@php
    // Static demo data — swap for a real Eloquent query/collection later.
    $stats = [
        ['label' => 'মোট অর্ডার', 'value' => '8,432', 'icon' => 'fa-receipt', 'tone' => 'tone-primary'],
        ['label' => 'চলমান অর্ডার', 'value' => 186, 'icon' => 'fa-spinner', 'tone' => 'tone-accent'],
        ['label' => 'পিকআপ সম্পন্ন', 'value' => '7,940', 'icon' => 'fa-circle-check', 'tone' => 'tone-success'],
        ['label' => 'মিস পিকআপ (নন-রিফান্ডেবল)', 'value' => 306, 'icon' => 'fa-circle-xmark', 'tone' => 'tone-info'],
    ];

    $orders = [
        [
            'id' => '#FS-10234',
            'customer' => 'তানজিলা রহমান',
            'restaurant' => 'আফতাব হোটেল',
            'amount' => 420,
            'payment_label' => 'পরিশোধিত',
            'payment_badge' => 'status-success',
            'date' => '12 সেপ্টে, 2026',
            'status_label' => 'পিকআপ সম্পন্ন',
            'status_badge' => 'status-success',
            'has_invoice' => true,
        ],
        [
            'id' => '#FS-10233',
            'customer' => 'ইমরান হোসেন',
            'restaurant' => 'গ্রিন লিফ বেকারি',
            'amount' => 210,
            'payment_label' => 'পরিশোধিত',
            'payment_badge' => 'status-success',
            'date' => '12 সেপ্টে, 2026',
            'status_label' => 'প্রসেসিং',
            'status_badge' => 'status-warning',
            'has_invoice' => false,
        ],
        [
            'id' => '#FS-10232',
            'customer' => 'নুসরাত জাহান',
            'restaurant' => "সুলতান'স ডাইন",
            'amount' => 950,
            'payment_label' => 'পরিশোধিত',
            'payment_badge' => 'status-success',
            'date' => '11 সেপ্টে, 2026',
            'status_label' => 'পিকআপে',
            'status_badge' => 'status-info',
            'has_invoice' => false,
        ],
        [
            'id' => '#FS-10231',
            'customer' => 'রাকিব হাসান',
            'restaurant' => 'মায়ের রান্নাঘর',
            'amount' => 330,
            'payment_label' => 'নন-রিফান্ডেবল',
            'payment_badge' => 'status-info',
            'date' => '10 সেপ্টে, 2026',
            'status_label' => 'মিস পিকআপ',
            'status_badge' => 'status-danger',
            'has_invoice' => false,
        ],
    ];
@endphp

@section('content')

    <div class="row g-3 mb-3">
        @foreach ($stats as $stat)
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon {{ $stat['tone'] }}"><i class="fa-solid {{ $stat['icon'] }}"></i></div>
                    <div>
                        <div class="stat-label">{{ $stat['label'] }}</div>
                        <div class="stat-value">{{ $stat['value'] }}</div>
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
            <select class="form-select form-select-sm" style="width:auto;">
                <option>সব স্ট্যাটাস</option>
                <option>প্রসেসিং</option>
                <option>পিকআপে</option>
                <option>পিকআপ সম্পন্ন</option>
                <option>মিস পিকআপ</option>
            </select>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                <table class="table" id="ordersTable" style="width:100%">
                    <thead>
                        <tr>
                            <th>অর্ডার আইডি</th>
                            <th>কাস্টমার</th>
                            <th>রেস্টুরেন্ট</th>
                            <th>পরিমাণ</th>
                            <th>পেমেন্ট</th>
                            <th>তারিখ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-end">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="cell-title">{{ $order['id'] }}</td>
                                <td>{{ $order['customer'] }}</td>
                                <td>{{ $order['restaurant'] }}</td>
                                <td>৳ {{ number_format($order['amount']) }}</td>
                                <td><span
                                        class="status-badge {{ $order['payment_badge'] }}">{{ $order['payment_label'] }}</span>
                                </td>
                                <td>{{ $order['date'] }}</td>
                                <td><span
                                        class="status-badge {{ $order['status_badge'] }}">{{ $order['status_label'] }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown action-dropdown">
                                        <button class="btn" data-bs-toggle="dropdown"><i
                                                class="fa-solid fa-ellipsis-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                                    data-bs-target="#orderDetailModal">
                                                    <i class="fa-regular fa-eye"></i> বিস্তারিত দেখুন
                                                </a>
                                            </li>

                                            @if ($order['has_invoice'])
                                                <li>
                                                    <a class="dropdown-item" href="#">
                                                        <i class="fa-solid fa-print"></i> ইনভয়েস প্রিন্ট
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Order Detail Modal --}}
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">অর্ডার বিস্তারিত — #FS-10234</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="mb-2">কাস্টমার তথ্য</h6>
                            <p class="mb-1 cell-title">তানজিলা রহমান</p>
                            <p class="mb-1 cell-sub">01712345678</p>
                            <p class="mb-0 cell-sub">ধানমন্ডি, ঢাকা</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-2">অর্ডার অগ্রগতি</h6>
                            <ul class="order-timeline">
                                <li class="done">
                                    <div class="tl-title">অর্ডার প্লেসড</div>
                                    <div class="tl-time">12 সেপ্টে, দুপুর 12:10</div>
                                </li>
                                <li class="done">
                                    <div class="tl-title">রেস্টুরেন্ট নিশ্চিত করেছে</div>
                                    <div class="tl-time">12 সেপ্টে, দুপুর 12:15</div>
                                </li>
                                <li class="done">
                                    <div class="tl-title">পিকআপ সম্পন্ন (ভেরিফিকেশন কোড মিলেছে)</div>
                                    <div class="tl-time">12 সেপ্টে, দুপুর 12:40</div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light-soft" data-bs-dismiss="modal">বন্ধ করুন</button>
                    <button class="btn btn-primary"><i class="fa-solid fa-print me-1"></i> ইনভয়েস প্রিন্ট</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        FSM.initTable('#ordersTable', {
            columnDefs: [{
                orderable: false,
                targets: -1
            }]
        });
    </script>
@endpush
