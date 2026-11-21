@extends('restaurant.layouts.app')

@section('title', 'প্রোফাইল ও সেটিংস')

@section('topbar')
    <div>
        <h5 class="mb-0">প্রোফাইল ও সেটিংস</h5>
    </div>
    
@endsection

@section('mobile_brand')
    <div class="brand mb-0">প্রোফাইল</div>
@endsection

@section('content')

    @php
        $img = fn($path, $fallback) => $path ? asset('storage/' . $path) : $fallback;
    @endphp

    {{-- ===== হেডার: Cover + Logo (AJAX upload) ===== --}}
    <div class="rest-profile-header">
        <div class="rest-cover-wrap">
            <img src="{{ \App\Models\FoodListing::resolveResturantCoverImageUrl($shop->cover_url) }}" alt="cover">
            <button type="button" class="edit-cover" id="editCoverBtn"><i class="fa-solid fa-camera"></i>কভার
                পরিবর্তন করুন</button>
            <input type="file" id="coverPhotoInput" accept="image/png,image/jpeg,image/webp" class="d-none">
        </div>
        <div class="header-body">
            <div class="avatar-wrap">
                <img id="avatarPreview" src="{{ \App\Models\FoodListing::resolveResturantImageUrl($shop->logo_url) }}"
                    alt="">
                <label class="edit-avatar" for="avatarPhotoInput" style="cursor:pointer;"><i
                        class="fa-solid fa-camera"></i></label>
                <input type="file" id="avatarPhotoInput" accept="image/png,image/jpeg,image/webp" class="d-none">
            </div>
            <h5 class="mb-0">{{ $shop->name }}</h5>
            <div class="small text-muted">রেস্টুরেন্ট · সদস্য যোগদান:
                {{ optional($shop->created_at)->translatedFormat('F Y') }}</div>
            <span class="badge {{ $shop->status === 'approved' ? 'badge-active' : 'badge-pending' }} px-3 py-1 mt-2">
                {{ $shop->status === 'approved' ? 'অনুমোদিত' : 'পর্যালোচনাধীন' }}
            </span>
        </div>
    </div>

    {{-- ===== ব্যবসার তথ্য ===== --}}
    <form action="{{ route('restaurant.profile.update') }}" method="POST" id="profileForm">
        @csrf

        <div class="rest-card">
            <h6 class="mb-3">ব্যবসার তথ্য</h6>

            <div class="mb-3">
                <label class="form-label">দোকানের নাম</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $shop->name) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">মালিকের নাম</label>
                <input type="text" name="owner_name" class="form-control"
                    value="{{ old('owner_name', $shop->owner_name) }}">
            </div>
            <div class="mb-3">
                <label class="form-label">ইমেইল</label>
                <input type="email" class="form-control" value="{{ $shop->email }}" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">মোবাইল নম্বর</label>
                <input type="tel" name="phone" class="form-control" value="{{ old('phone', $shop->phone) }}"
                    required>
            </div>
            <div class="mb-3">
                <label class="form-label">ঠিকানা</label>
                <textarea name="address" class="form-control" rows="2">{{ old('address', $shop->address) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">বিবরণ</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $shop->description) }}</textarea>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">খোলার সময়</label>
                    <input type="time" name="opening_time" class="form-control"
                        value="{{ old('opening_time', $shop->opening_time ? substr($shop->opening_time, 0, 5) : '') }}">
                </div>
                <div class="col-6">
                    <label class="form-label">বন্ধের সময়</label>
                    <input type="time" name="closing_time" class="form-control"
                        value="{{ old('closing_time', $shop->closing_time ? substr($shop->closing_time, 0, 5) : '') }}">
                </div>
            </div>
            <div class="text-end">
                <button type="submit" class="btn btn-rest-primary ">সংরক্ষণ করুন</button>
            </div>
        </div>
    </form>

    {{-- ===== পেআউট অ্যাকাউন্ট ===== --}}
    <form action="{{ route('restaurant.profile.payout') }}" method="POST" id="payoutForm">
        @csrf

        <div class="rest-card">
            <h6 class="mb-3">পেআউট অ্যাকাউন্ট</h6>

            <div class="mb-3">
                <label class="form-label">পদ্ধতি</label>
                <select name="payout_method_id" id="payoutMethodSelect" class="form-select" required>
                    <option value="">-- নির্বাচন করুন --</option>
                    @foreach ($payoutMethods as $method)
                        <option value="{{ $method->id }}" data-bank="{{ $method->is_bank ? 1 : 0 }}"
                            @selected(old('payout_method_id', $shop->payout_method_id) == $method->id)>
                            {{ $method->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">অ্যাকাউন্ট নম্বর</label>
                <input type="text" name="payout_account_number" class="form-control"
                    value="{{ old('payout_account_number', $shop->payout_account_number) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">অ্যাকাউন্ট হোল্ডারের নাম</label>
                <input type="text" name="payout_account_holder_name" class="form-control"
                    value="{{ old('payout_account_holder_name', $shop->payout_account_holder_name) }}" required>
            </div>

            {{-- শুধু Bank method হলে দেখাবে --}}
            <div id="bankFields" style="display:none;">
                <div class="mb-3">
                    <label class="form-label">ব্যাংকের নাম</label>
                    <input type="text" name="payout_bank_name" class="form-control"
                        value="{{ old('payout_bank_name', $shop->payout_bank_name) }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">ব্রাঞ্চের নাম (ঐচ্ছিক)</label>
                    <input type="text" name="payout_branch_name" class="form-control"
                        value="{{ old('payout_branch_name', $shop->payout_branch_name) }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">Routing Number (ঐচ্ছিক)</label>
                    <input type="text" name="payout_routing_number" class="form-control"
                        value="{{ old('payout_routing_number', $shop->payout_routing_number) }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">বর্তমান Password (নিরাপত্তার জন্য)</label>
                <input type="password" name="current_password" class="form-control" required
                    autocomplete="current-password">
            </div>
            <div class="text-end">
                <button type="submit" class="btn btn-rest-primary ">আপডেট করুন</button>
            </div>
        </div>
    </form>

<div class="rest-card mt-4"><h5>পাসওয়ার্ড পরিবর্তন</h5><form method="POST" action="{{ route('restaurant.profile.password') }}">@csrf @method('PUT')
<label for="security-current" class="form-label">বর্তমান পাসওয়ার্ড</label><input id="security-current" class="form-control mb-3" type="password" name="current_password" autocomplete="current-password" required>
<label for="security-new" class="form-label">নতুন পাসওয়ার্ড</label><input id="security-new" class="form-control mb-3" type="password" name="password" minlength="12" maxlength="100" autocomplete="new-password" required>
<label for="security-confirm" class="form-label">নতুন পাসওয়ার্ড আবার দিন</label><input id="security-confirm" class="form-control mb-3" type="password" name="password_confirmation" minlength="12" maxlength="100" autocomplete="new-password" required>
<button class="btn btn-rest-primary">পাসওয়ার্ড পরিবর্তন করুন</button></form></div>
@endsection

@push('scripts')
    <script>
        // ---- Logo / Cover AJAX upload ----
        (function() {
            const csrf = @json(csrf_token());
            const MAX_BYTES = 5 * 1024 * 1024;
            const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

            function setupUpload({
                input,
                img,
                url,
                field
            }) {
                input.addEventListener('change', async function() {
                    const file = input.files[0];
                    if (!file) return;

                    // client-side দ্রুত check (server-এ আবার validate হয়)
                    if (!ALLOWED.includes(file.type)) {
                        restToast('শুধু JPG, PNG বা WEBP ছবি দিন।');
                        input.value = '';
                        return;
                    }
                    if (file.size > MAX_BYTES) {
                        restToast('ছবির সাইজ সর্বোচ্চ 5MB হতে পারবে।');
                        input.value = '';
                        return;
                    }

                    const oldSrc = img.src;
                    const localUrl = URL.createObjectURL(file);
                    img.src = localUrl; // সাথে সাথে preview
                    img.style.opacity = '.6';

                    const fd = new FormData();
                    fd.append(field, file);

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: fd
                        });
                        const data = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            img.src = oldSrc; // fail হলে আগের ছবি ফিরিয়ে দাও
                            const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
                            restToast(firstErr || data.message || 'আপলোড ব্যর্থ হয়েছে।');
                            return;
                        }

                        img.src = data.url;
                        restToast(data.message);
                    } catch (e) {
                        img.src = oldSrc;
                        restToast('নেটওয়ার্ক সমস্যা, আবার চেষ্টা করুন।');
                    } finally {
                        img.style.opacity = '';
                        URL.revokeObjectURL(localUrl);
                        input.value = '';
                    }
                });
            }

            const coverInput = document.getElementById('coverPhotoInput');
            const avatarInput = document.getElementById('avatarPhotoInput');

            document.getElementById('editCoverBtn')?.addEventListener('click', () => coverInput.click());

            setupUpload({
                input: coverInput,
                img: document.querySelector('.rest-cover-wrap img'),
                url: @json(route('restaurant.ajax.profile.cover')),
                field: 'cover_url'
            });
            setupUpload({
                input: avatarInput,
                img: document.getElementById('avatarPreview'),
                url: @json(route('restaurant.ajax.profile.logo')),
                field: 'logo_url'
            });
        })();

        // ---- payout: bank হলে bank field দেখাও, না হলে hide + disable ----
        (function() {
            const select = document.getElementById('payoutMethodSelect');
            const bankBox = document.getElementById('bankFields');

            function toggleBankFields() {
                const opt = select.options[select.selectedIndex];
                const isBank = opt && opt.dataset.bank === '1';

                bankBox.style.display = isBank ? 'block' : 'none';
                bankBox.querySelectorAll('input').forEach(i => i.disabled = !isBank);
                bankBox.querySelector('[name="payout_bank_name"]').required = isBank;
            }

            select.addEventListener('change', toggleBankFields);
            toggleBankFields();
        })();

        @if (session('status'))
            document.addEventListener('DOMContentLoaded', function() {
                restToast(@json(session('status')));
            });
        @endif

        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', function() {
                restToast(@json($errors->first()));
            });
        @endif
    </script>
@endpush
