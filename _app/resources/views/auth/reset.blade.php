@extends('auth.layout')
@section('title', 'নতুন পাসওয়ার্ড')
@section('content')
    <h1>নতুন পাসওয়ার্ড দিন</h1>
    <p class="auth-subtitle">নতুন পাসওয়ার্ড দিয়ে আবার আপনার অ্যাকাউন্টে লগইন করতে পারবেন।</p>
    <form method="POST" action="{{ route('account.password.update', $role) }}" data-auth-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="auth-field">
            <label for="email">ইমেইল</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" maxlength="255" required>
        </div>
        <div class="auth-field">
            <label for="password">নতুন পাসওয়ার্ড</label>
            <div class="auth-password">
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="100" required aria-describedby="password-hint">
                <button type="button" class="auth-toggle" data-password-toggle="password" aria-label="পাসওয়ার্ড দেখান" aria-pressed="false">দেখান</button>
            </div>
            <p id="password-hint" class="auth-hint">অন্তত ১২ অক্ষরের পাসওয়ার্ড ব্যবহার করুন।</p>
        </div>
        <div class="auth-field">
            <label for="password-confirmation">পাসওয়ার্ড আবার লিখুন</label>
            <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="100" required>
        </div>
        <button type="submit" class="auth-submit auth-form-action">পাসওয়ার্ড সংরক্ষণ করুন</button>
    </form>
    <a class="auth-back" href="{{ route('account.password.request', $role) }}">নতুন রিসেট লিংক চাই</a>
    <a class="auth-back" href="{{ route($role.'.login') }}">← লগইনে ফিরে যান</a>
@endsection