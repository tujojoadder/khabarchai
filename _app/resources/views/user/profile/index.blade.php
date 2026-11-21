@extends('user.layouts.app')

@section('title', 'প্রোফাইল — KhabarChai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/user/css/profile.css') }}">
    <style>
        /* mobile/tablet-e fixed topbar nai, tai 35px-i jothesto */
        @media (max-width: 991.98px) {
            body {
                padding-top: 30px;
            }
        }

        .profile-page-title {
            font-size: 1.4rem;
            padding: 0 1rem;
        }

        @media (min-width: 992px) {
            .profile-page-title {
                font-size: 1.6rem;
                padding: 0;
            }
        }

        /* card-er bhitore name ekhon h2, age h1-er moto dekhabe */
        .profile-card h2 {
            font-size: 1.3rem;
            margin: 0;
        }
    </style>
@endpush

@section('content')
    <div class="profile-shell pb-4">

        <h1 class="profile-page-title mb-3">প্রোফাইল</h1>

        <div class="profile-card">
            <div class="profile-avatar-wrap">
                <img src="{{ \App\Models\FoodListing::UserResolveImageUrl(null) }}" class="profile-avatar" alt="profile">
            </div>
            <h2>{{ $user->name }}</h2>
            <p class="profile-email">{{ $user->email }}</p>

            <div class="profile-stats">
                <div class="profile-stat">
                    <strong>{{ number_format($ordersCount) }}</strong>
                    <span>মোট অর্ডার</span>
                </div>
                <div class="profile-stat">
                    <strong>{{ number_format($followingCount) }}</strong>
                    <span>প্রিয় দোকান</span>
                </div>
                <div class="profile-stat">
                    <strong>৳{{ number_format($savings) }}</strong>
                    <span>নথিভুক্ত সাশ্রয়</span>
                </div>
            </div>
        </div>

        <section class="profile-card profile-edit" aria-labelledby="profile-edit-title">
            <div class="profile-edit-heading">
                <span class="profile-edit-icon"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span>
                <div><h2 id="profile-edit-title">প্রোফাইল তথ্য</h2><p>আপনার পরিচয় ও যোগাযোগের তথ্য আপডেট করুন</p></div>
            </div>
            @if(session('success'))<div class="profile-message" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="profile-message profile-message-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ route('user.profile.update') }}" class="profile-edit-form">
                @csrf @method('PUT')
                <div class="profile-edit-grid">
                    <div class="profile-field"><label for="profile-name">আপনার নাম</label><input id="profile-name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="120" required></div>
                    <div class="profile-field"><label for="profile-phone">মোবাইল নম্বর</label><input id="profile-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="01XXXXXXXXX" autocomplete="tel-national" inputmode="numeric" pattern="01[3-9][0-9]{8}" minlength="11" maxlength="11" required><small>অর্ডার ও পেমেন্টে এই নম্বর ব্যবহার হবে</small></div>
                </div>
                <div class="profile-password-heading"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>অ্যাকাউন্টের নিরাপত্তা</span></div>
                <div class="profile-field"><label for="profile-current-password">বর্তমান পাসওয়ার্ড</label><input id="profile-current-password" type="password" name="current_password" autocomplete="current-password" required><small>পরিবর্তন সংরক্ষণের জন্য বর্তমান পাসওয়ার্ড দিন</small></div>
                <div class="profile-edit-grid">
                    <div class="profile-field"><label for="profile-password">নতুন পাসওয়ার্ড <span>(ঐচ্ছিক)</span></label><input id="profile-password" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="কমপক্ষে ১২ অক্ষর"></div>
                    <div class="profile-field"><label for="profile-password-confirmation">নতুন পাসওয়ার্ড আবার লিখুন</label><input id="profile-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" maxlength="72"></div>
                </div>
                <button type="submit" class="profile-save"><i class="fa-solid fa-check" aria-hidden="true"></i> পরিবর্তন সংরক্ষণ করুন</button>
            </form>
        </section>
        <div class="profile-section-label">অ্যাকাউন্ট</div>
        <div class="profile-group">
            <a href="{{ route('user.orders') }}">
                <i class="fa-solid fa-bag-shopping"></i>
                <span>আমার অর্ডার</span>
                <i class="fa-solid fa-chevron-left"></i>
            </a>

            <a href="{{ route('user.following') }}">
                <i class="fa-solid fa-heart"></i>
                <span>পছন্দের দোকান</span>
                <i class="fa-solid fa-chevron-left"></i>
            </a>
        </div>

        <form method="POST" action="{{ route('user.logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i> লগ আউট
            </button>
        </form>


    </div>
@endsection
