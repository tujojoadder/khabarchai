@extends('auth.layout')
@section('title', 'পাসওয়ার্ড পুনরুদ্ধার')
@section('content')
    <h1>পাসওয়ার্ড ভুলে গেছেন?</h1>
    <p class="auth-subtitle">আপনার অ্যাকাউন্টের ইমেইল দিন। পাসওয়ার্ড পরিবর্তনের লিংক পাঠিয়ে দেব।</p>
    <form method="POST" action="{{ route('account.password.email', $role) }}" data-auth-form>
        @csrf
        <div class="auth-field">
            <label for="email">ইমেইল</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="example@email.com" autocomplete="email" maxlength="255" required>
        </div>
        <p class="auth-hint">ইনবক্সে না পেলে স্প্যাম ফোল্ডার দেখুন।</p>
        <button type="submit" class="auth-submit auth-form-action">রিসেট লিংক পাঠান <span aria-hidden="true">→</span></button>
    </form>
    <a class="auth-back" href="{{ route($role.'.login') }}">← লগইনে ফিরে যান</a>
@endsection