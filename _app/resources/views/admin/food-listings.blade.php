@extends('admin.layouts.app')

@section('title', 'ফুড লিস্টিং')
@section('page_title', 'ফুড লিস্টিং')

@php
    // Static demo data — swap for a real Eloquent query/collection later.
    $stats = [
        ['label' => 'সক্রিয় লিস্টিং', 'value' => '1,924', 'icon' => 'fa-bowl-food', 'tone' => 'tone-success'],
        ['label' => 'গড় ছাড়', 'value' => '38%', 'icon' => 'fa-tags', 'tone' => 'tone-accent'],
        ['label' => 'মেয়াদোত্তীর্ণ প্রায়', 'value' => 42, 'icon' => 'fa-clock', 'tone' => 'tone-primary'],
    ];

    $listings = [
        [
            'name' => 'মাটন বিরিয়ানি বক্স',
            'restaurant' => 'আফতাব হোটেল',
            'price_old' => 350,
            'price' => 180,
            'discount' => 49,
            'qty_label' => '12 প্যাকেট',
            'expires' => 'আজ, রাত 10টা',
            'status' => 'live',
            'image' => 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=100&h=100&fit=crop',
        ],
        [
            'name' => 'মিক্সড পেস্ট্রি বান্ডেল',
            'restaurant' => 'গ্রিন লিফ বেকারি',
            'price_old' => 450,
            'price' => 200,
            'discount' => 56,
            'qty_label' => '6 বক্স',
            'expires' => 'আজ, রাত 9টা',
            'status' => 'low',
            'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=100&h=100&fit=crop',
        ],
        [
            'name' => 'তাজা সবজি বক্স',
            'restaurant' => 'স্পাইস গার্ডেন',
            'price_old' => 280,
            'price' => 120,
            'discount' => 57,
            'qty_label' => '0 বক্স',
            'expires' => 'গতকাল',
            'status' => 'expired',
            'image' => 'https://images.unsplash.com/photo-1490474418585-ba9bad8fd0ea?w=100&h=100&fit=crop',
        ],
    ];

    $statusMeta = [
        'live' => ['badge' => 'status-success', 'label' => 'লাইভ'],
        'low' => ['badge' => 'status-warning', 'label' => 'প্রায় শেষ'],
        'expired' => ['badge' => 'status-neutral', 'label' => 'মেয়াদোত্তীর্ণ'],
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
                <h2>ফুড লিস্টিং</h2>
                <div class="panel-sub">উদ্বৃত্ত খাবারের তালিকা</div>
            </div>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" style="width:auto;">
                    <option>সব ক্যাটাগরি</option>
                    <option>রান্না করা খাবার</option>
                    <option>বেকারি</option>
                    <option>সবজি ও ফল</option>
                </select>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#foodModal">
                    <i class="fa-solid fa-plus me-1"></i> নতুন লিস্টিং
                </button>
            </div>
        </div>

        <div class="panel-body p-0">
            <div class="table-wrapper">
                <table class="table" id="foodTable" style="width:100%">
                    <thead>
                        <tr>
                            <th>খাবার</th>
                            <th>রেস্টুরেন্ট</th>
                            <th>মূল্য</th>
                            <th>পরিমাণ বাকি</th>
                            <th>মেয়াদ শেষ</th>
                            <th>স্ট্যাটাস</th>
                            <th class="text-end">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($listings as $item)
                            <tr>
                                <td>
                                    <div class="entity-cell">
                                        <img class="food-thumb" src="{{ $item['image'] }}" alt="{{ $item['name'] }}">
                                        <div>
                                            <div class="cell-title">{{ $item['name'] }}</div>
                                            <div class="cell-sub">
                                                <span class="price-old">৳ {{ number_format($item['price_old']) }}</span>
                                                <span class="discount-tag">৳ {{ number_format($item['price']) }}
                                                    ({{ $item['discount'] }}% ছাড়)
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item['restaurant'] }}</td>
                                <td>৳ {{ number_format($item['price']) }}</td>
                                <td>{{ $item['qty_label'] }}</td>
                                <td>{{ $item['expires'] }}</td>
                                <td>
                                    <span class="status-badge {{ $statusMeta[$item['status']]['badge'] }}">
                                        {{ $statusMeta[$item['status']]['label'] }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown action-dropdown">
                                        <button class="btn" data-bs-toggle="dropdown"><i
                                                class="fa-solid fa-ellipsis-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="#">
                                                    <i class="fa-regular fa-eye"></i> বিস্তারিত দেখুন
                                                </a>
                                            </li>

                                            @if ($item['status'] !== 'expired')
                                                <li>
                                                    <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                                        data-bs-target="#foodModal">
                                                        <i class="fa-regular fa-pen-to-square"></i> এডিট করুন
                                                    </a>
                                                </li>
                                            @endif

                                            <li>
                                                <a class="dropdown-item text-danger" href="#"
                                                    data-fsm-confirm="লিস্টিংটি সরিয়ে ফেলবেন?"
                                                    data-fsm-name="{{ $item['name'] }}"
                                                    data-fsm-success="লিস্টিং সরানো হয়েছে">
                                                    <i class="fa-solid fa-trash"></i> সরিয়ে ফেলুন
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

    {{-- Add/Edit Food Modal --}}
    <div class="modal fade" id="foodModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">নতুন ফুড লিস্টিং যুক্ত করুন</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ url('admin/food-listings') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">খাবারের নাম</label>
                                <input type="text" name="name" class="form-control"
                                    placeholder="যেমনঃ মাটন বিরিয়ানি বক্স">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">রেস্টুরেন্ট নির্বাচন করুন</label>
                                <select name="restaurant" class="form-select">
                                    <option>আফতাব হোটেল</option>
                                    <option>গ্রিন লিফ বেকারি</option>
                                    <option>সুলতান'স ডাইন</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">মূল মূল্য (৳)</label>
                                <input type="number" name="price_old" class="form-control" placeholder="350">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">ছাড়ের মূল্য (৳)</label>
                                <input type="number" name="price" class="form-control" placeholder="180">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">পরিমাণ</label>
                                <input type="number" name="quantity" class="form-control" placeholder="12">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">মেয়াদ শেষের সময়</label>
                                <input type="datetime-local" name="expires_at" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">ক্যাটাগরি</label>
                                <select name="category" class="form-select">
                                    <option>রান্না করা খাবার</option>
                                    <option>বেকারি</option>
                                    <option>সবজি ও ফল</option>
                                    <option>মিষ্টান্ন</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light-soft" data-bs-dismiss="modal">বাতিল</button>
                    <button class="btn btn-primary" id="saveFoodBtn">সংরক্ষণ করুন</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        FSM.initTable('#foodTable', {
            columnDefs: [{
                orderable: false,
                targets: -1
            }]
        });

        $('#saveFoodBtn').on('click', function() {
            $('#foodModal').modal('hide');
            FSM.toast('ফুড লিস্টিং সংরক্ষণ করা হয়েছে');
        });
    </script>
@endpush
