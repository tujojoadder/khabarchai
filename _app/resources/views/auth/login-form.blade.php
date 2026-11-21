<h1>{{ $role === 'user' ? 'আবার স্বাগতম' : ($role === 'restaurant' ? 'আপনার দোকানে স্বাগতম' : 'অ্যাডমিন লগইন') }}</h1>
<p class="auth-subtitle">{{ $role === 'user' ? 'পছন্দের খাবার খুঁজতে আপনার অ্যাকাউন্টে লগইন করুন।' : ($role === 'restaurant' ? 'অর্ডার, খাবার ও পেআউট এক জায়গায় সামলান।' : 'আপনার অ্যাকাউন্ট দিয়ে প্যানেলে প্রবেশ করুন।') }}</p>
<form method="POST" action="{{ route($role.'.login.submit') }}" data-auth-form>
    @csrf
    <div class="auth-field">
        <label for="email">ইমেইল</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="example@email.com" autocomplete="username" maxlength="255" required>
    </div>
    <div class="auth-field">
        <label for="password">পাসওয়ার্ড</label>
        <div class="auth-password">
            <input id="password" type="password" name="password" placeholder="আপনার পাসওয়ার্ড" autocomplete="current-password" required>
            <button type="button" class="auth-toggle" data-password-toggle="password" aria-label="পাসওয়ার্ড দেখান" aria-pressed="false">দেখান</button>
        </div>
    </div>
    <div class="auth-options">
        <label class="auth-remember"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> মনে রাখুন</label>
        <a href="{{ route('account.password.request', $role) }}">পাসওয়ার্ড ভুলে গেছেন?</a>
    </div>
    <button type="submit" class="auth-submit">লগইন করুন <span aria-hidden="true">→</span></button>
</form>
@if ($role === 'user')
    <div class="auth-divider"><span>অথবা</span></div>
    <a class="auth-google" href="{{ route('user.google.redirect') }}"><svg class="auth-google-mark" aria-hidden="true" width="20" height="20" viewBox="0 0 48 48"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.9-3.6 6.1-8.8 6.1-14.9Z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5c-1.8 1.2-4.1 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.2A20.4 20.4 0 0 0 24 44Z"/><path fill="#FBBC05" d="M12.6 27.6a12.3 12.3 0 0 1 0-7.2v-5.2H5.8a20 20 0 0 0 0 17.6l6.8-5.2Z"/><path fill="#EA4335" d="M24 12c3 0 5.6 1 7.7 3l5.8-5.8A19.6 19.6 0 0 0 24 4 20.4 20.4 0 0 0 5.8 15.2l6.8 5.2C14.2 15.6 18.7 12 24 12Z"/></svg> গুগল দিয়ে চালিয়ে যান</a>
@endif
