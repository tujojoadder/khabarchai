@extends('admin.layouts.app')

@section('title', 'রেস্টুরেন্ট পেআউট')
@section('page_title', 'রেস্টুরেন্ট পেআউট')

@php
    // Static demo data — swap for a real Eloquent query/collection later.
    $stats = [
        ['label' => 'মোট বকেয়া', 'value' => '৳ 54,200', 'icon' => 'fa-wallet', 'tone' => 'tone-primary'],
        ['label' => 'এই মাসে প্রদত্ত', 'value' => '৳ 640,500', 'icon' => 'fa-circle-check', 'tone' => 'tone-success'],
        ['label' => 'অপেক্ষমাণ অনুরোধ', 'value' => 7, 'icon' => 'fa-clock', 'tone' => 'tone-accent'],
        ['label' => 'যুক্ত ব্যাংক অ্যাকাউন্ট', 'value' => 368, 'icon' => 'fa-building-columns', 'tone' => 'tone-info'],
    ];

    $payouts = [
        [
            'restaurant' => 'আফতাব হোটেল',
            'sales' => 124000,
            'commission' => 12400,
            'payable' => 111600,
            'progress' => 100,
            'status' => 'processed',
        ],
        [
            'restaurant' => 'গ্রিন লিফ বেকারি',
            'sales' => 43500,
            'commission' => 5440,
            'payable' => 38060,
            'progress' => 0,
            'status' => 'pending',
        ],
        [
            'restaurant' => "সুলতান'স ডাইন",
            'sales' => 211000,
            'commission' => 16880,
            'payable' => 194120,
            'progress' => 0,
            'status' => 'pending',
        ],
    ];

    $statusMeta = [
        'processed' => ['badge' => 'status-success', 'label' => 'প্রসেসড'],
        'pending' => ['badge' => 'status-warning', 'label' => 'পেন্ডিং'],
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
                <h2>পেআউট হিস্টোরি</h2>
                <div class="panel-sub">রেস্টুরেন্টদের পেমেন্ট প্রক্রিয়াকরণ</div>
            </div>
            <select class="form-select form-select-sm" style="width:auto;">
                <option>সব স্ট্যাটাস</option>
                <option>পেন্ডিং</option>
                <option>প্রসেসড</option>
            </select>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                <table class="table" id="payoutsTable" style="width:100%">
                    <thead>
                        <tr>
                            <th>রেস্টুরেন্ট</th>
                            <th>মোট বিক্রয়</th>
                            <th>কমিশন কর্তন</th>
                            <th>প্রদেয় পরিমাণ</th>
                            <th>অগ্রগতি</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-end">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payouts as $p)
                            <tr>
                                <td class="cell-title">{{ $p['restaurant'] }}</td>
                                <td>৳ {{ number_format($p['sales']) }}</td>
                                <td>৳ {{ number_format($p['commission']) }}</td>
                                <td>৳ {{ number_format($p['payable']) }}</td>
                                <td>
                                    <div class="payout-progress"><span style="width:{{ $p['progress'] }}%"></span></div>
                                </td>
                                <td>
                                    <span class="status-badge {{ $statusMeta[$p['status']]['badge'] }}">
                                        {{ $statusMeta[$p['status']]['label'] }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @if ($p['status'] === 'processed')
                                        <button class="btn btn-sm-icon btn-light-soft" data-bs-toggle="tooltip"
                                            title="রসিদ দেখুন">
                                            <i class="fa-regular fa-file-lines"></i>
                                        </button>
                                    @else
                                        <button class="btn btn-sm btn-success" data-fsm-confirm="পেআউট প্রসেস করবেন?"
                                            data-fsm-name="{{ $p['restaurant'] }} — ৳ {{ number_format($p['payable']) }}"
                                            data-fsm-success="পেআউট সফলভাবে প্রসেস করা হয়েছে">
                                            <i class="fa-solid fa-money-bill-transfer me-1"></i> প্রসেস করুন
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        FSM.initTable('#payoutsTable', {
            columnDefs: [{
                orderable: false,
                targets: -1
            }]
        });
    </script>
@endpush
