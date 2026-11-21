@extends('admin.layouts.app')

@section('page_title', 'রেস্টুরেন্ট ম্যানেজমেন্ট')


@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/form-design.css') }}">
    <style>
        /* Search box overlaid on the map — move into form-design.css if you prefer */
        .location-search-row {
            position: absolute;
            top: 14px;
            left: 14px;
            right: 14px;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 8px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .15);
            padding: 10px 14px;
        }

        .location-search-row i {
            color: #6b7280;
        }

        .location-search-row input {
            border: none;
            outline: none;
            flex: 1;
            font-size: .92rem;
        }

        .accuracy-note {
            font-size: .76rem;
            color: #6b7280;
            margin-top: 4px;
            display: block;
        }
    </style>
@endpush

@section('content')
    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>নতুন রেস্টুরেন্ট যোগ করুন</h2>

            </div>
            <a href="{{ route('admin.restaurants') }}" class="btn btn-sm btn-light-soft form-back-btn">
                <i class="fa-solid fa-arrow-left"></i>
                <span class="fb-label">ফিরে যান</span>
            </a>
        </div>

        <div class="panel-body">
            <form action="{{ route('admin.restaurants.store') }}" method="POST" enctype="multipart/form-data"
                id="restaurantForm">
                @csrf

                {{-- ===== BASIC INFO ===== --}}
                <div class="form-section">

                    <div class="form-section-body">
                        <div class="row g-3">
                            <div class="col-md-12 field-group @error('name') has-error @enderror">
                                <label>Restaurant Name <span class="req">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" class="form-control"
                                    placeholder="যেমনঃ আল-মদিনা হোটেল" required>
                                @error('name')
                                    <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-6 field-group">
                                <label>Owner Name</label>
                                <input type="text" name="owner_name" value="{{ old('owner_name') }}" class="form-control"
                                    placeholder="মালিকের নাম" required>
                            </div>
                            <div class="col-md-6 field-group @error('email') has-error @enderror">
                                <label>Email <span class="req">*</span></label>
                                <input type="email" name="email" value="{{ old('email') }}" class="form-control"
                                    placeholder="example@mail.com" required>
                                @error('email')
                                    <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-6 field-group @error('phone') has-error @enderror">
                                <label>Phone <span class="req">*</span></label>
                                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control"
                                    placeholder="01XXXXXXXXX" required>
                                @error('phone')
                                    <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-6 field-group @error('password') has-error @enderror">
                                <label>Password <span class="req">*</span></label>
                                <input type="password" name="password" class="form-control" minlength="12"
                                    placeholder="কমপক্ষে ১২ ক্যারেক্টার" required>
                                @error('password')
                                    <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===== IMAGES ===== --}}
                <div class="form-section">
                    <div class="form-section-head">
                        <div class="fs-icon"><i class="fa-solid fa-image"></i></div>
                        <div>
                            <h2>ছবি</h2>
                            <span>Logo ও Cover photo আপলোড করুন</span>
                        </div>
                    </div>
                    <div class="form-section-body">
                        <div class="row g-3">
                            <div class="col-md-6 field-group">
                                <label>Logo</label>
                                <div class="upload-dropzone">
                                    <img id="logoPreview" style="display:none">
                                    <button type="button" class="dz-remove"><i class="fa-solid fa-xmark"></i></button>
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <div class="dz-title">Logo আপলোড করুন</div>
                                    <div class="dz-sub">PNG, JPG, WEBP — max 5MB</div>
                                    <input type="file" name="logo_url" id="logoInput" class="js-image-validate"
                                        data-label="Logo" accept="image/png,image/jpeg,image/webp">
                                </div>
                            </div>
                            <div class="col-md-6 field-group">
                                <label>Cover Photo</label>
                                <div class="upload-dropzone">
                                    <img id="coverPreview" style="display:none">
                                    <button type="button" class="dz-remove"><i class="fa-solid fa-xmark"></i></button>
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <div class="dz-title">Cover Photo আপলোড করুন</div>
                                    <div class="dz-sub">PNG, JPG, WEBP — max 5MB</div>
                                    <input type="file" name="cover_url" id="coverInput" class="js-image-validate"
                                        data-label="Cover Photo" accept="image/png,image/jpeg,image/webp">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===== LOCATION ===== --}}
                <div class="form-section">
                    <div class="form-section-head">
                        <div class="fs-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div>
                            <h2>ঠিকানা</h2>
                            <span>Division নির্বাচন করলেই পরের ধাপ চালু হবে, অথবা ম্যাপ থেকে সরাসরি পিন করুন</span>
                        </div>
                    </div>
                    <div class="form-section-body">
                        <div class="field-group">
                            <label>Exact Location</label>
                            <button type="button" id="pickLocationBtn" class="location-pick-btn">
                                <span class="lp-left">
                                    <i id="pickLocationIcon" class="fa-solid fa-location-dot"></i>
                                    <span id="pickLocationLabel">ম্যাপে সিলেক্ট করতে ট্যাপ করুন</span>
                                </span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                            <span id="pickLocationAccuracy" class="accuracy-note" style="display:none;"></span>
                            <input type="hidden" name="latitude" id="reviewLatitude" value="{{ old('latitude') }}">
                            <input type="hidden" name="longitude" id="reviewLongitude" value="{{ old('longitude') }}">
                        </div>
                        <div class="field-group">
                            <label>Address</label>
                            <textarea name="address" rows="2" class="form-control" placeholder="সম্পূর্ণ ঠিকানা লিখুন">{{ old('address') }}</textarea>
                        </div>

                        <div class="location-row mb-3">
                            <div class="field-group mb-0">
                                <label>Division</label>
                                <select name="division_id" id="divisionSelect" class="form-select">
                                    <option value="">-- নির্বাচন করুন --</option>
                                    @foreach ($divisions as $division)
                                        <option value="{{ $division->id }}"
                                            {{ old('division_id') == $division->id ? 'selected' : '' }}>
                                            {{ $division->bn_name ?? $division->name_en }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field-group mb-0">
                                <label>District</label>
                                <select name="district_id" id="districtSelect" class="form-select" disabled>
                                    <option value="">প্রথমে Division নির্বাচন করুন</option>
                                </select>
                            </div>
                            <div class="field-group mb-0">
                                <label>Upazila</label>
                                <select name="upazila_id" id="upazilaSelect" class="form-select" disabled>
                                    <option value="">প্রথমে District নির্বাচন করুন</option>
                                </select>
                            </div>
                        </div>


                    </div>
                </div>

                {{-- ===== STATUS ===== --}}
                @if(auth('admin')->user()->canAccess('restaurants.approve'))
                <div class="form-section">
                    <div class="form-section-head">
                        <div class="fs-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div>
                            <h2>Status</h2>
                        </div>
                    </div>
                    <div class="form-section-body">
                        <div class="field-group">
                            <label>Approval Status</label>
                            <div class="status-pill-group">
                                <input type="radio" name="status" id="status-pending" value="pending"
                                    {{ old('status', 'pending') == 'pending' ? 'checked' : '' }}>
                                <label for="status-pending">Pending</label>
                                <input type="radio" name="status" id="status-approved" value="approved"
                                    {{ old('status') == 'approved' ? 'checked' : '' }}>
                                <label for="status-approved">Approved</label>
                                <input type="radio" name="status" id="status-rejected" value="rejected"
                                    {{ old('status') == 'rejected' ? 'checked' : '' }}>
                                <label for="status-rejected">Rejected</label>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- ===== OPENING HOURS ===== --}}
                @else
                    <input type="hidden" name="status" value="pending">
                    <p class="text-muted">নতুন রেস্টুরেন্ট অনুমোদনের অপেক্ষায় থাকবে। অনুমোদনের অনুমতি থাকা অ্যাডমিন যাচাই করবেন।</p>
                @endif
                <div class="form-section">
                    <div class="form-section-head">
                        <div class="fs-icon"><i class="fa-solid fa-clock"></i></div>
                        <div>
                            <h2>খোলা-বন্ধের সময়</h2>
                            <span>ঐচ্ছিক — পরে Edit করেও দেওয়া যাবে</span>
                        </div>
                    </div>
                    <div class="form-section-body">
                        <div class="row g-3">
                            <div class="col-md-6 field-group @error('opening_time') has-error @enderror">
                                <label>Opening Time</label>
                                <input type="time" name="opening_time" value="{{ old('opening_time') }}"
                                    class="form-control">
                                <small class="text-muted">যেমন: 06:00 AM</small>

                                @error('opening_time')
                                    <div class="field-error">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="col-md-6 field-group @error('closing_time') has-error @enderror">
                                <label>Closing Time</label>
                                <input type="time" name="closing_time" value="{{ old('closing_time') }}"
                                    class="form-control">
                                <small class="text-muted">যেমন: 10:00 PM</small>

                                @error('closing_time')
                                    <div class="field-error">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>


                {{-- ===== PAYOUT ===== --}}
                <div class="form-section">
                    <div class="form-section-head">
                        <div class="fs-icon"><i class="fa-solid fa-money-bill-transfer"></i></div>
                        <div>
                            <h2>Payout তথ্য</h2>
                            <span>Method নির্বাচন করলে প্রয়োজনীয় ফিল্ড দেখাবে</span>
                        </div>
                    </div>
                    <div class="form-section-body">

                        <div class="field-group @error('payout_method_id') has-error @enderror">
                            <label>Payout Method <span class="req">*</span></label>
                            <select name="payout_method_id" id="payoutMethodSelect" class="form-select">
                                <option value="">-- নির্বাচন করুন --</option>
                                @foreach ($payoutMethods as $method)
                                    <option value="{{ $method->id }}" data-bank="{{ $method->is_bank ? 1 : 0 }}"
                                        {{ old('payout_method_id') == $method->id ? 'selected' : '' }}>
                                        {{ $method->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('payout_method_id')
                                <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                                </div>
                            @enderror
                        </div>
                        {{-- bKash / Nagad style (non-bank) --}}
                        <div class="row g-3 mt-1 payout-fields payout-fields-wallet" style="display:none;">
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_account_number"
                                    value="{{ old('payout_account_number') }}" class="form-control"
                                    placeholder="Account Number" required>
                            </div>
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_account_holder_name"
                                    value="{{ old('payout_account_holder_name') }}" class="form-control"
                                    placeholder="Account Holder Name" required>
                            </div>
                        </div>

                        {{-- Bank style --}}
                        <div class="row g-3 mt-1 payout-fields payout-fields-bank" style="display:none;">
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_account_number"
                                    value="{{ old('payout_account_number') }}" class="form-control"
                                    placeholder="Account Number">
                            </div>
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_account_holder_name"
                                    value="{{ old('payout_account_holder_name') }}" class="form-control"
                                    placeholder="Account Holder Name">
                            </div>
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_bank_name" value="{{ old('payout_bank_name') }}"
                                    class="form-control" placeholder="Bank Name">
                            </div>
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_branch_name" value="{{ old('payout_branch_name') }}"
                                    class="form-control" placeholder="Branch Name (optional)">
                            </div>
                            <div class="col-md-6 field-group">
                                <input type="text" name="payout_routing_number"
                                    value="{{ old('payout_routing_number') }}" class="form-control"
                                    placeholder="Routing Number (optional)">
                            </div>
                        </div>

                    </div>
                </div>

                <div class="form-footer-bar">
                    <a href="{{ route('admin.restaurants') }}" class="btn btn-light-soft">বাতিল</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check"></i> Restaurant তৈরি করুন
                    </button>
                </div>
            </form>

            {{-- ===== Full-page Location picker modal ===== --}}
            <div id="locationModal" class="location-modal d-none">
                <div class="location-modal-header">
                    <button type="button" id="locationModalClose" class="location-modal-close">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div class="location-modal-titlebox">
                        <strong>Select Exact Location</strong>
                        <span> <i class="fa-solid fa-location-crosshairs"></i> Current Location Icon ক্লিক করুন</span>
                    </div>
                    <button type="button" id="locationModalConfirm" class="location-modal-confirm">
                        <i class="fa-solid fa-check"></i> Done
                    </button>
                </div>
                <div class="location-map-wrap" style="position:relative;">

                    <div id="locationMap" class="location-map"></div>
                    <button type="button" id="locateMeBtn" class="locate-me-btn">
                        <i class="fa-solid fa-location-crosshairs"></i>
                    </button>
                </div>
                <div class="location-modal-hint">
                    <i class="fa-solid fa-location-crosshairs"></i>
                    <span>নির্ভুলতার জন্য: Current Location আইকনে ক্লিক করুন, তারপর Pin ঠিক জায়গায় বসান।</span>
                </div>
            </div>

        </div><!-- /panel-body -->
    </div><!-- /panel -->
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // ---- cascading location select ----
            const divisionSelect = document.getElementById('divisionSelect');
            const districtSelect = document.getElementById('districtSelect');
            const upazilaSelect = document.getElementById('upazilaSelect');

            function resetSelect(select, placeholder) {
                select.innerHTML = `<option value="">${placeholder}</option>`;
                select.disabled = true;
            }

            function fillSelect(select, items, preselectId = null) {
                items.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.bn_name || item.name_en;
                    if (preselectId && String(item.id) === String(preselectId)) {
                        opt.selected = true;
                    }
                    select.appendChild(opt);
                });
                select.disabled = false;
            }

            function loadDistricts(divisionId, preselectDistrictId = null) {
                resetSelect(districtSelect, 'লোড হচ্ছে...');
                resetSelect(upazilaSelect, 'প্রথমে District নির্বাচন করুন');

                if (!divisionId) {
                    resetSelect(districtSelect, 'প্রথমে Division নির্বাচন করুন');
                    return Promise.resolve();
                }

                return fetch(`/admin/locations/districts/${divisionId}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        resetSelect(districtSelect, '-- নির্বাচন করুন --');
                        fillSelect(districtSelect, data, preselectDistrictId);
                    });
            }

            function loadUpazilas(districtId) {
                resetSelect(upazilaSelect, 'লোড হচ্ছে...');

                if (!districtId) {
                    resetSelect(upazilaSelect, 'প্রথমে District নির্বাচন করুন');
                    return;
                }

                fetch(`/admin/locations/upazilas/${districtId}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        resetSelect(upazilaSelect, '-- নির্বাচন করুন --');
                        fillSelect(upazilaSelect, data);
                    });
            }

            divisionSelect.addEventListener('change', function() {
                loadDistricts(this.value);
            });

            districtSelect.addEventListener('change', function() {
                loadUpazilas(this.value);
            });

            // ---- image dropzone preview ----
            document.querySelectorAll('.upload-dropzone').forEach(zone => {
                const input = zone.querySelector('input[type="file"]');
                const img = zone.querySelector('img');
                const removeBtn = zone.querySelector('.dz-remove');

                input.addEventListener('change', function() {
                    if (!this.files || !this.files[0]) return;

                    // Validate FIRST (type + 5MB size). If it fails, the shared
                    // validator already alerted the user and cleared the input —
                    // so just hide any old preview and stop, don't read the file.
                    if (window.claudeValidateImageInput && !window.claudeValidateImageInput(this)) {
                        img.style.display = 'none';
                        zone.classList.remove('has-preview');
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = e => {
                        img.src = e.target.result;
                        img.style.display = 'block';
                        zone.classList.add('has-preview');
                    };
                    reader.readAsDataURL(this.files[0]);
                });

                removeBtn?.addEventListener('click', function(e) {
                    e.preventDefault();
                    input.value = '';
                    img.style.display = 'none';
                    zone.classList.remove('has-preview');
                });
            });

            // ---- payout method toggle ----
            const payoutSelect = document.getElementById('payoutMethodSelect');
            const walletFields = document.querySelector('.payout-fields-wallet');
            const bankFields = document.querySelector('.payout-fields-bank');

            function togglePayoutFields() {
                const selected = payoutSelect.options[payoutSelect.selectedIndex];
                const isBank = selected && selected.dataset.bank === '1';

                walletFields.style.display = 'none';
                bankFields.style.display = 'none';

                walletFields.querySelectorAll('input').forEach(i => i.disabled = true);
                bankFields.querySelectorAll('input').forEach(i => i.disabled = true);

                if (!payoutSelect.value) return;

                if (isBank) {
                    bankFields.style.display = 'flex';
                    bankFields.querySelectorAll('input').forEach(i => i.disabled = false);
                } else {
                    walletFields.style.display = 'flex';
                    walletFields.querySelectorAll('input').forEach(i => i.disabled = false);
                }
            }

            payoutSelect.addEventListener('change', togglePayoutFields);
            togglePayoutFields();

            // ---- Exact Location picker (full-page Google Map modal) ----
            (function() {
                const DHAKA_CENTER = {
                    lat: 23.6850,
                    lng: 90.3563
                };

                // Rough bounding box for Bangladesh — used to bias search & the map viewport
                const BD_BOUNDS = {
                    north: 26.75,
                    south: 20.50,
                    east: 92.75,
                    west: 88.00
                };

                const districtsData = @json($districts);

                const modal = document.getElementById('locationModal');
                const mapEl = document.getElementById('locationMap');
                const pickBtn = document.getElementById('pickLocationBtn');
                const pickLabel = document.getElementById('pickLocationLabel');
                const pickIcon = document.getElementById('pickLocationIcon');
                const accuracyNote = document.getElementById('pickLocationAccuracy');
                const searchInput = document.getElementById('locationSearchInput');
                const latInput = document.getElementById('reviewLatitude');
                const lngInput = document.getElementById('reviewLongitude');

                let map = null;
                let marker = null;
                let accuracyCircle = null;
                let autocomplete = null;
                let tempLatLng = null;
                let mapsLoadPromise = null;
                let geocoder = null;

                function loadGoogleMaps() {
                    if (mapsLoadPromise) return mapsLoadPromise;
                    mapsLoadPromise = new Promise((resolve, reject) => {
                        if (window.google && window.google.maps && window.google.maps.places)
                            return resolve();
                        window.__initLocationMap = resolve;
                        const script = document.createElement('script');
                        // libraries=places is required for the address search box below
                        script.src =
                            'https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&libraries=places&callback=__initLocationMap&loading=async';
                        script.async = true;
                        script.onerror = reject;
                        document.head.appendChild(script);
                    });
                    return mapsLoadPromise;
                }

                function haversineKm(lat1, lng1, lat2, lng2) {
                    const R = 6371;
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLng = (lng2 - lng1) * Math.PI / 180;
                    const a = Math.sin(dLat / 2) ** 2 +
                        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                        Math.sin(dLng / 2) ** 2;
                    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                }

                function nearestDistrict(lat, lng) {
                    let best = null,
                        bestDist = Infinity;
                    for (const d of districtsData) {
                        if (!d.lat || !d.lon) continue;
                        const dist = haversineKm(lat, lng, parseFloat(d.lat), parseFloat(d.lon));
                        if (dist < bestDist) {
                            bestDist = dist;
                            best = d;
                        }
                    }
                    return best;
                }

                function clearAccuracyCircle() {
                    if (accuracyCircle) {
                        accuracyCircle.setMap(null);
                        accuracyCircle = null;
                    }
                    accuracyNote.style.display = 'none';
                }

                function drawAccuracyCircle(latLng, radiusMeters) {
                    clearAccuracyCircle();
                    accuracyCircle = new google.maps.Circle({
                        map,
                        center: latLng,
                        radius: radiusMeters,
                        strokeColor: '#1f7a4d',
                        strokeOpacity: 0.5,
                        strokeWeight: 1,
                        fillColor: '#1f7a4d',
                        fillOpacity: 0.12,
                    });
                    accuracyNote.textContent =
                        `আনুমানিক নির্ভুলতা ±${Math.round(radiusMeters)} মিটার — Pin ড্র্যাগ করে সঠিক জায়গায় বসান`;
                    accuracyNote.style.display = 'block';
                }

                function syncFormFromLatLng(latLng) {
                    const lat = typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat;
                    const lng = typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng;

                    const nearest = nearestDistrict(lat, lng);
                    if (nearest) {
                        divisionSelect.value = nearest.division_id;
                        loadDistricts(nearest.division_id, nearest.id).then(() => {
                            loadUpazilas(nearest.id);
                        });
                    }

                    if (!geocoder) geocoder = new google.maps.Geocoder();
                    geocoder.geocode({
                        location: {
                            lat,
                            lng
                        },
                        region: 'BD'
                    }, (results, status) => {
                        const addrField = document.querySelector('textarea[name="address"]');
                        if (status === 'OK' && results[0]) {
                            addrField.value = results[0].formatted_address;
                        } else if (nearest && !addrField.value.trim()) {
                            addrField.value = nearest.name_en;
                        }
                    });
                }

                function setLabel(lat, lng) {
                    pickBtn.classList.add('is-set');
                    pickIcon.classList.remove('fa-location-dot');
                    pickIcon.classList.add('fa-circle-check');
                    pickLabel.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
                }

                function placeMarker(latLng, sync = true) {
                    tempLatLng = latLng;
                    if (marker) {
                        marker.setPosition(latLng);
                    } else {
                        marker = new google.maps.Marker({
                            position: latLng,
                            map: map,
                            draggable: true
                        });
                        marker.addListener('dragend', () => {
                            tempLatLng = marker.getPosition();
                            clearAccuracyCircle(); // manual placement supersedes GPS accuracy
                            syncFormFromLatLng(tempLatLng);
                        });
                    }
                    if (sync) syncFormFromLatLng(latLng);
                }

                async function ensureMap() {
                    await loadGoogleMaps();
                    if (map) return;

                    map = new google.maps.Map(mapEl, {
                        center: DHAKA_CENTER,
                        zoom: 7,
                        streetViewControl: false,
                        mapTypeControl: false,
                        fullscreenControl: false,
                        gestureHandling: 'greedy',
                    });

                    // Clicking now recenters + zooms in, so the next click/drag is far more precise
                    map.addListener('click', (e) => {
                        clearAccuracyCircle();
                        placeMarker(e.latLng);
                        map.panTo(e.latLng);
                        if (map.getZoom() < 16) map.setZoom(17);
                    });

                    // Address search — biases results to Bangladesh and jumps + zooms to rooftop level
                    autocomplete = new google.maps.places.Autocomplete(searchInput, {
                        bounds: new google.maps.LatLngBounds({
                            lat: BD_BOUNDS.south,
                            lng: BD_BOUNDS.west
                        }, {
                            lat: BD_BOUNDS.north,
                            lng: BD_BOUNDS.east
                        }),
                        componentRestrictions: {
                            country: 'bd'
                        },
                        fields: ['geometry', 'formatted_address'],
                    });

                    autocomplete.addListener('place_changed', () => {
                        const place = autocomplete.getPlace();
                        if (!place.geometry || !place.geometry.location) return;
                        clearAccuracyCircle();
                        map.panTo(place.geometry.location);
                        map.setZoom(18);
                        placeMarker(place.geometry.location, false);
                        if (place.formatted_address) {
                            document.querySelector('textarea[name="address"]').value = place
                                .formatted_address;
                        }
                        syncFormFromLatLng(place.geometry.location);
                    });
                }

                function recenterForCurrentState() {
                    const savedLat = parseFloat(latInput.value);
                    const savedLng = parseFloat(lngInput.value);

                    if (!isNaN(savedLat) && !isNaN(savedLng)) {
                        const pos = new google.maps.LatLng(savedLat, savedLng);
                        map.setCenter(pos);
                        map.setZoom(18);
                        placeMarker(pos, false);
                        setLabel(savedLat, savedLng);
                        return;
                    }

                    map.setCenter(DHAKA_CENTER);
                    map.setZoom(7);
                }

                pickBtn.addEventListener('click', async function() {
                    modal.classList.remove('d-none');
                    await ensureMap();
                    google.maps.event.trigger(map, 'resize');
                    recenterForCurrentState();
                });

                document.getElementById('locationModalClose').addEventListener('click', function() {
                    modal.classList.add('d-none');
                });

                document.getElementById('locationModalConfirm').addEventListener('click', function() {
                    if (tempLatLng) {
                        const lat = typeof tempLatLng.lat === 'function' ? tempLatLng.lat() : tempLatLng
                            .lat;
                        const lng = typeof tempLatLng.lng === 'function' ? tempLatLng.lng() : tempLatLng
                            .lng;
                        latInput.value = lat;
                        lngInput.value = lng;
                        setLabel(lat, lng);
                    }
                    modal.classList.add('d-none');
                });

                document.getElementById('locateMeBtn').addEventListener('click', function() {
                    const btn = this;

                    if (!navigator.geolocation) {
                        Swal.fire('দুঃখিত', 'আপনার ব্রাউজার Location সাপোর্ট করে না।', 'error');
                        return;
                    }

                    const originalHtml = btn.innerHTML;
                    const originalWidth = btn.style.width;
                    btn.disabled = true;
                    btn.style.width = 'auto';
                    btn.style.padding = '8px 12px';
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' +
                        '<span style="font-size:.75rem;">খোঁজা হচ্ছে</span>';

                    function restoreBtn() {
                        btn.disabled = false;
                        btn.style.width = originalWidth;
                        btn.style.padding = '';
                        btn.innerHTML = originalHtml;
                    }

                    function onSuccess(pos) {
                        restoreBtn();
                        const latLng = new google.maps.LatLng(pos.coords.latitude, pos.coords
                            .longitude);
                        map.setCenter(latLng);
                        map.setZoom(18);
                        placeMarker(latLng);
                        // Show the real GPS accuracy so the person knows whether to fine-tune the pin
                        if (pos.coords.accuracy) {
                            drawAccuracyCircle(latLng, pos.coords.accuracy);
                        }
                    }

                    function onError(err) {
                        // প্রথমে high accuracy দিয়ে চেষ্টা করে fail করলে, একবার low-accuracy
                        // (WiFi/cell-tower ভিত্তিক) fallback হিসেবে চেষ্টা করি — সম্পূর্ণ silent fail না করে
                        navigator.geolocation.getCurrentPosition(onSuccess, (err2) => {
                            restoreBtn();
                            let msg = 'আপনার Location খুঁজে পাওয়া যায়নি। আবার চেষ্টা করুন।';
                            if (err2.code === 1) {
                                msg =
                                    'Location Access Deny করা আছে। ব্রাউজার/ফোনের সেটিংস থেকে Location Allow করুন।';
                            } else if (err2.code === 2) {
                                msg = 'GPS/Location বন্ধ আছে। ফোনের Location সার্ভিস ON করুন।';
                            } else if (err2.code === 3) {
                                msg =
                                    'Location খুঁজে পেতে দেরি হচ্ছে। খোলা জায়গায় গিয়ে আবার চেষ্টা করুন, অথবা সার্চ বক্সে ঠিকানা লিখুন।';
                            }
                            Swal.fire('Location পাওয়া যায়নি', msg, 'warning');
                        }, {
                            enableHighAccuracy: false,
                            timeout: 10000,
                            maximumAge: 60000
                        });
                    }

                    navigator.geolocation.getCurrentPosition(onSuccess, onError, {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 0
                    });
                });
            })();

        });
    </script>
@endpush
