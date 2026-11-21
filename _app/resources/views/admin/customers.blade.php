@extends('admin.layouts.app')

@section('title', 'কাস্টমার ম্যানেজমেন্ট')
@section('page_title', 'কাস্টমার ম্যানেজমেন্ট')

@php
    // Static demo data — swap for a real Eloquent query/collection later.
    $stats = [
        ['label' => 'মোট কাস্টমার', 'value' => '12,480', 'icon' => 'fa-users', 'tone' => 'tone-success'],
        ['label' => 'নতুন এই মাসে', 'value' => 586, 'icon' => 'fa-user-plus', 'tone' => 'tone-accent'],
        ['label' => 'ব্লকড কাস্টমার', 'value' => 23, 'icon' => 'fa-user-slash', 'tone' => 'tone-primary'],
    ];

    $customers = [
        [
            'name' => 'তানজিলা রহমান',
            'email' => 'tanzila.r@mail.com',
            'phone' => '01712345678',
            'joined' => '12 জানু, 2025',
            'orders' => 48,
            'spent' => 18450,
            'status' => 'active',
            'avatar' => 'https://i.pravatar.cc/72?img=32',
        ],
        [
            'name' => 'ইমরান হোসেন',
            'email' => 'imran.h@mail.com',
            'phone' => '01899876543',
            'joined' => '3 মার্চ, 2025',
            'orders' => 12,
            'spent' => 4200,
            'status' => 'active',
            'avatar' => 'https://i.pravatar.cc/72?img=15',
        ],
        [
            'name' => 'নুসরাত জাহান',
            'email' => 'nusrat.j@mail.com',
            'phone' => '01911223344',
            'joined' => '27 মে, 2024',
            'orders' => 96,
            'spent' => 39780,
            'status' => 'blocked',
            'avatar' => 'https://i.pravatar.cc/72?img=45',
        ],
        [
            'name' => 'রাকিব হাসান',
            'email' => 'rakib.h@mail.com',
            'phone' => '0161234567',
            'joined' => '9 আগস্ট, 2024',
            'orders' => 31,
            'spent' => 11300,
            'status' => 'active',
            'avatar' => 'https://i.pravatar.cc/72?img=22',
        ],
    ];

    $statusMeta = [
        'active' => ['badge' => 'status-success', 'label' => 'সক্রিয়'],
        'blocked' => ['badge' => 'status-danger', 'label' => 'ব্লকড'],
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
                <h2>কাস্টমারের তালিকা</h2>
                <div class="panel-sub">নিবন্ধিত সকল কাস্টমার</div>
            </div>
            <select class="form-select form-select-sm" style="width:auto;">
                <option>সব স্ট্যাটাস</option>
                <option>সক্রিয়</option>
                <option>ব্লকড</option>
            </select>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                <table class="table" id="customersTable" style="width:100%">
                    <thead>
                        <tr>
                            <th>কাস্টমার</th>
                            <th>ফোন নম্বর</th>
                            <th>যোগদানের তারিখ</th>
                            <th>মোট অর্ডার</th>
                            <th>মোট খরচ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-end">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $c)
                            <tr>
                                <td>
                                    <div class="entity-cell">
                                        <img class="customer-avatar" src="{{ $c['avatar'] }}" alt="{{ $c['name'] }}">
                                        <div>
                                            <div class="cell-title">{{ $c['name'] }}</div>
                                            <div class="cell-sub">{{ $c['email'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $c['phone'] }}</td>
                                <td>{{ $c['joined'] }}</td>
                                <td>{{ $c['orders'] }}</td>
                                <td>৳ {{ number_format($c['spent']) }}</td>
                                <td>
                                    <span class="status-badge {{ $statusMeta[$c['status']]['badge'] }}">
                                        {{ $statusMeta[$c['status']]['label'] }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown action-dropdown">
                                        <button class="btn" data-bs-toggle="dropdown"><i
                                                class="fa-solid fa-ellipsis-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="#">
                                                    <i class="fa-regular fa-eye"></i> প্রোফাইল দেখুন
                                                </a>
                                            </li>

                                            @if ($c['status'] === 'active')
                                                <li>
                                                    <a class="dropdown-item text-danger" href="#"
                                                        data-fsm-confirm="কাস্টমারকে ব্লক করবেন?"
                                                        data-fsm-name="{{ $c['name'] }}"
                                                        data-fsm-success="কাস্টমার ব্লক করা হয়েছে">
                                                        <i class="fa-solid fa-ban"></i> ব্লক করুন
                                                    </a>
                                                </li>
                                            @elseif ($c['status'] === 'blocked')
                                                <li>
                                                    <a class="dropdown-item" href="#"
                                                        data-fsm-confirm="কাস্টমারকে আনব্লক করবেন?"
                                                        data-fsm-name="{{ $c['name'] }}"
                                                        data-fsm-success="কাস্টমার আনব্লক করা হয়েছে">
                                                        <i class="fa-solid fa-check text-success"></i> আনব্লক করুন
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

@endsection

@push('scripts')
    <script>
        FSM.initTable('#customersTable', {
            columnDefs: [{
                orderable: false,
                targets: -1
            }]
        });
    </script>
@endpush
