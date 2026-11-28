@extends('restaurant.layouts.app')

@section('title', 'নতুন লিস্টিং যোগ করুন')

@section('topbar')
    <div>
        <h5 class="mb-0">নতুন সারপ্লাস লিস্টিং</h5>
    </div>
    <a href="/restaurant/food-listings" class="btn  btn-rest-outline"><i class="fa-solid fa-xmark me-1"></i>বাতিল</a>
@endsection

@section('mobile_brand')
    <div class="brand mb-0">নতুন লিস্টিং</div>
@endsection

@section('content')

    <form id="addListingForm" method="POST" action="{{ route('restaurant.food-listings.store') }}"
        enctype="multipart/form-data">
        @csrf

        <div class="rest-form-section-title">ছবি ও নাম</div>

        <div class="rest-upload-box mb-3 js-image-upload">
            <input type="file" id="foodImage" name="image" accept="image/*" class="d-none js-image-validate"
                data-label="খাবারের ছবি">
            <div class="js-upload-placeholder">
                <i class="fa-solid fa-camera"></i>
                খাবারের ছবি আপলোড করুন
                <div class="small mt-1">সর্বোচ্চ 5MB, JPG/PNG</div>
            </div>
            <img class="js-upload-preview" alt="preview">
            <button type="button" class="js-upload-remove" aria-label="ছবি মুছুন">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="mb-3">
            <label class="form-label">খাবারের নাম</label>
            <input type="text" name="name" value="{{ old('name') }}" class="form-control"
                placeholder="যেমন: চিকেন বিরিয়ানি বক্স" required>
        </div>
        <div class="mb-3">
            <label class="form-label">বিবরণ</label>
            <textarea name="description" class="form-control" rows="2" placeholder="খাবারের সংক্ষিপ্ত বিবরণ লিখুন">{{ old('description') }}</textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">ক্যাটাগরি</label>
            <select name="food_category_id" class="form-select" required>
                <option value="">ক্যাটাগরি নির্বাচন করুন</option>

                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" {{ old('food_category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="rest-form-section-title">পরিমাণ ও মূল্য</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">মোট কয়টা অর্ডার/বক্স</label>
                <input type="number" name="quantity" class="form-control" placeholder="যেমন: 5"
                    value="{{ old('quantity') }}" min="1" required>
            </div>
            <div class="col-6">
                <label class="form-label">প্রতি অর্ডারে পরিমাণ</label>
                <input type="number" name="item_quantity" class="form-control" placeholder="যেমন: 3"
                    value="{{ old('item_quantity') }}" min="1" required>
            </div>
            <div class="col-6">
                <label class="form-label">আইটেমের একক</label>
                <select name="item_unit_id" class="form-select" required>
                    <option value="">নির্বাচন করুন</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" {{ old('item_unit_id') == $unit->id ? 'selected' : '' }}>
                            {{ $unit->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="rest-price-box row g-3 mt-3">
            <div class="col-6">
                <label class="form-label">আসল মূল্য (৳)</label>
                <input type="number" name="original_price" step="0.01" min="0.01" max="999999.99"
                    value="{{ old('original_price') }}" id="origPrice" class="form-control" placeholder="যেমন: 150"
                    required>
            </div>
            <div class="col-6">
                <label class="form-label">ছাড়ের মূল্য (৳)</label>
                <input type="number" name="discounted_price" step="0.01"
                    min="{{ \App\Models\SiteSetting::minimumOnlinePayment() }}" max="999999.99"
                    value="{{ old('discounted_price') }}" id="discPrice" class="form-control" placeholder="যেমন: 70"
                    required>
                <small class="text-muted">ন্যূনতম
                    ৳{{ rtrim(rtrim(number_format(\App\Models\SiteSetting::minimumOnlinePayment(), 2, '.', ''), '0'), '.') }}</small>
            </div>
            <div class="col-12">
                <span class="rest-discount-badge" id="discBadge">ছাড়: 0%</span>
            </div>
        </div>

        <div class="rest-form-section-title">পিকআপ ও মেয়াদ</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">পিকআপ তারিখ</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-regular fa-calendar"></i></span>
                    <input type="date" name="pickup_date" id="pickupDate" class="form-control"
                        min="{{ today()->toDateString() }}" value="{{ old('pickup_date', today()->toDateString()) }}"
                        required>
                </div>
            </div>
            <div class="col-6">
                <label class="form-label">শুরুর সময়</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-regular fa-clock"></i></span>
                    <input type="time" name="pickup_start_time" id="pickupStartTime"
                        value="{{ old('pickup_start_time', substr($restaurant->opening_time ?? '19:00', 0, 5)) }}"
                        class="form-control" required>
                </div>
            </div>
            <div class="col-6">
                <label class="form-label">শেষ সময়</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-regular fa-clock"></i></span>
                    <input type="time" name="pickup_end_time" id="pickupEndTime"
                        value="{{ old('pickup_end_time', substr($restaurant->closing_time ?? '21:00', 0, 5)) }}"
                        class="form-control" required>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">পিকআপ ঠিকানা</label>
                <input type="text" name="pickup_address" class="form-control"
                    value="{{ old('pickup_address', $restaurant->address) }}" placeholder="দোকানের ঠিকানা (ডিফল্ট)">
            </div>
        </div>

        <div class="d-grid gap-2 mt-4 mb-3">
            <button type="submit" class="btn btn-rest-primary py-2">লিস্টিং প্রকাশ করুন</button>
        </div>
    </form>

@endsection

@section('fab')
@endsection
@push('scripts')
    <script>
        (function() {
            var origPrice = document.getElementById('origPrice');
            var discPrice = document.getElementById('discPrice');
            var discBadge = document.getElementById('discBadge');

            function updateDiscount() {
                var orig = parseFloat(origPrice.value) || 0;
                var disc = parseFloat(discPrice.value) || 0;
                var pct = 0;
                if (orig > 0 && disc >= 0 && disc <= orig) {
                    pct = Math.round(((orig - disc) / orig) * 100);
                }
                discBadge.textContent = 'ছাড়: ' + pct + '%';
            }
            origPrice?.addEventListener('input', updateDiscount);
            discPrice?.addEventListener('input', updateDiscount);
        })();
    </script>
@endpush
