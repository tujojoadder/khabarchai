@extends('admin.layouts.app')

@section('title', 'কমিশন')
@section('page_title', 'কমিশন')

@php
    // Static demo data — swap for a real Eloquent query/collection later.
    $stats = [
        ['label' => 'এই মাসের কমিশন আয়', 'value' => '৳ 214,300', 'icon' => 'fa-sack-dollar', 'tone' => 'tone-success'],
        ['label' => 'গড় কমিশন হার', 'value' => '12.5%', 'icon' => 'fa-percent', 'tone' => 'tone-accent'],
        ['label' => 'কাস্টম রেট রেস্টুরেন্ট', 'value' => 9, 'icon' => 'fa-store', 'tone' => 'tone-primary'],
    ];

    $defaultRate = 12.5;

    $customRates = [
        [
            'restaurant' => 'আফতাব হোটেল',
            'rate' => '10%',
            'effective_date' => '1 জানু, 2026',
            'status' => 'active',
        ],
        [
            'restaurant' => "সুলতান'স ডাইন",
            'rate' => '8%',
            'effective_date' => '15 মার্চ, 2026',
            'status' => 'active',
        ],
    ];

    $statusMeta = [
        'active' => ['badge' => 'status-success', 'label' => 'সক্রিয়'],
    ];
@endphp

@section('content')

    <div class="row g-3 mb-3">
        @foreach ($stats as $stat)
            <div class="col-sm-4">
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
                <h2>ডিফল্ট কমিশন হার</h2>
                <div class="panel-sub">সকল নতুন রেস্টুরেন্টের জন্য প্রযোজ্য হার</div>
            </div>
        </div>
        <div class="panel-body">
            <div class="commission-slider-row">
                <input type="range" min="0" max="30" value="{{ $defaultRate }}" step="0.5"
                    id="commissionRange">
                <span class="slider-value" id="commissionValue">{{ $defaultRate }}%</span>
            </div>
            <p class="form-text mt-2">এই হার প্রতিটি অর্ডারের বিক্রয়মূল্য থেকে প্ল্যাটফর্ম কমিশন হিসেবে কাটা হবে।</p>
            <button class="btn btn-primary mt-2" id="saveCommissionBtn">
                <i class="fa-solid fa-floppy-disk me-1"></i> হার সংরক্ষণ করুন
            </button>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>রেস্টুরেন্ট-ভিত্তিক কাস্টম হার</h2>
                <div class="panel-sub">নির্দিষ্ট রেস্টুরেন্টের জন্য আলাদা কমিশন হার</div>
            </div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#customCommissionModal">
                <i class="fa-solid fa-plus me-1"></i> কাস্টম হার যুক্ত করুন
            </button>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                <table class="table" id="commissionTable" style="width:100%">
                    <thead>
                        <tr>
                            <th>রেস্টুরেন্ট</th>
                            <th>কমিশন হার</th>
                            <th>কার্যকর তারিখ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-end">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customRates as $row)
                            <tr>
                                <td class="cell-title">{{ $row['restaurant'] }}</td>
                                <td>{{ $row['rate'] }}</td>
                                <td>{{ $row['effective_date'] }}</td>
                                <td>
                                    <span class="status-badge {{ $statusMeta[$row['status']]['badge'] }}">
                                        {{ $statusMeta[$row['status']]['label'] }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown action-dropdown">
                                        <button class="btn" data-bs-toggle="dropdown"><i
                                                class="fa-solid fa-ellipsis-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                                    data-bs-target="#customCommissionModal">
                                                    <i class="fa-regular fa-pen-to-square"></i> এডিট করুন
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-danger" href="#"
                                                    data-fsm-confirm="কাস্টম হার সরিয়ে ডিফল্টে ফেরত দেবেন?"
                                                    data-fsm-name="{{ $row['restaurant'] }}"
                                                    data-fsm-success="ডিফল্ট হারে ফিরিয়ে দেওয়া হয়েছে">
                                                    <i class="fa-solid fa-rotate-left"></i> ডিফল্টে ফেরত
                                                </a>
                                            </li>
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

    {{-- Custom Commission Modal --}}
    <div class="modal fade" id="customCommissionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">কাস্টম কমিশন হার</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ url('admin/commission') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">রেস্টুরেন্ট নির্বাচন করুন</label>
                            <select name="restaurant" class="form-select">
                                <option>আফতাব হোটেল</option>
                                <option>গ্রিন লিফ বেকারি</option>
                                <option>সুলতান'স ডাইন</option>
                            </select>
                        </div>
                        <div class="mb-1">
                            <label class="form-label">কমিশন হার (%)</label>
                            <input type="number" name="rate" class="form-control" placeholder="যেমনঃ 10">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light-soft" data-bs-dismiss="modal">বাতিল</button>
                    <button class="btn btn-primary" id="saveCustomCommissionBtn">সংরক্ষণ করুন</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        FSM.initTable('#commissionTable', {
            searching: false,
            columnDefs: [{
                orderable: false,
                targets: -1
            }]
        });

        const range = document.getElementById('commissionRange');
        const rangeVal = document.getElementById('commissionValue');
        range.addEventListener('input', () => {
            rangeVal.textContent = range.value + '%';
        });

        $('#saveCommissionBtn').on('click', () => FSM.toast('ডিফল্ট কমিশন হার সংরক্ষণ করা হয়েছে'));
        $('#saveCustomCommissionBtn').on('click', function() {
            $('#customCommissionModal').modal('hide');
            FSM.toast('কাস্টম কমিশন হার সংরক্ষণ করা হয়েছে');
        });
    </script>
@endpush
