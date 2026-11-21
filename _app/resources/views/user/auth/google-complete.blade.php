@extends('user.layouts.app')

@section('title', 'অ্যাকাউন্ট সম্পন্ন করুন — KhabarChai')

@push('styles')
    @include('user.auth._styles')
@endpush

@section('content')
    <div class="auth-shell">
        <div class="auth-form-col">
            <div class="auth-card">

                <h1>প্রায় শেষ!</h1>
                <p class="sub">আপনার নাম ও মোবাইল নম্বর দিন এবং একটি পাসওয়ার্ড সেট করুন</p>

                <form method="POST" action="{{ route('user.google.complete.store') }}">
                    @csrf

                    {{-- Email (Google theke, change kora jabe na) --}}
                    <div class="auth-field">
                        <label>ইমেইল</label>
                        <div class="auth-input-wrap" style="opacity:.75;">
                            <i class="fa-brands fa-google"></i>
                            <input type="email" value="{{ $googleSignup['email'] }}" readonly>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="name">আপনার নাম</label>
                        <div class="auth-input-wrap">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" id="name" name="name"
                                value="{{ old('name', $googleSignup['name']) }}" placeholder="আপনার পুরো নাম">
                        </div>
                        @error('name')
                            <span style="color:var(--color-primary);font-size:.76rem;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="phone">মোবাইল নম্বর <span aria-hidden="true">*</span></label>
                        <div class="auth-input-wrap">
                            <i class="fa-solid fa-phone"></i>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                                placeholder="01XXXXXXXXX" autocomplete="tel-national" inputmode="numeric"
                                pattern="01[3-9][0-9]{8}" minlength="11" maxlength="11" required aria-describedby="phone-help">
                        </div>
                        <small id="phone-help">পেমেন্ট ও অর্ডারের যোগাযোগের জন্য এই নম্বর ব্যবহার হবে।</small>
                        @error('phone')<span class="text-danger" role="alert">{{ $message }}</span>@enderror
                    </div>
                    <div class="auth-field">
                        <label for="password">পাসওয়ার্ড</label>
                        <div class="auth-input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="কমপক্ষে ১২ অক্ষর">
                            <i class="fa-regular fa-eye toggle-pass" id="togglePass"></i>
                        </div>
                        @error('password')
                            <span style="color:var(--color-primary);font-size:.76rem;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <label for="password_confirmation">পাসওয়ার্ড আবার লিখুন</label>
                        <div class="auth-input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                placeholder="পাসওয়ার্ড নিশ্চিত করুন">
                        </div>
                    </div>

                    <button type="submit" class="auth-submit">অ্যাকাউন্ট তৈরি করুন</button>
                </form>

                <p class="auth-switch">
                    <a href="{{ route('user.login') }}">← লগইন পেজে ফিরে যান</a>
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#togglePass').on('click', function() {
                const $inp = $('#password, #password_confirmation');
                const isPass = $('#password').attr('type') === 'password';
                $inp.attr('type', isPass ? 'text' : 'password');
                $(this).toggleClass('fa-eye fa-eye-slash');
            });
        });
    </script>
@endpush
