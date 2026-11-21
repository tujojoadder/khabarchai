<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /**
     * Step 1: Google-er account picker-e pathao.
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Step 2: Google ekhane ferot pathay.
     * - Registered thakle -> direct login
     * - Na thakle -> session-e data rekhe "complete profile" page-e pathao
     */
    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Google login failed', ['exception' => $e::class]);

            return redirect()->route('user.login')
                ->withErrors(['email' => 'গুগল লগইন ব্যর্থ হয়েছে, আবার চেষ্টা করুন।']);
        }

        $raw = $googleUser->user ?? [];
        $verified = $raw['email_verified'] ?? $raw['verified_email'] ?? false;
        if (! in_array($verified, [true, 1, 'true', '1'], true)) {
            return redirect()->route('user.login')->withErrors(['email' => 'Google verified email প্রয়োজন।']);
        }
        $googleId = $googleUser->getId();
        $providerEmail = $googleUser->getEmail();
        if (! is_scalar($googleId) || ! preg_match('/^[A-Za-z0-9_-]{1,255}$/D', (string) $googleId)
            || ! is_string($providerEmail) || strlen($providerEmail) > 255
            || ! filter_var($providerEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('user.login')->withErrors(['email' => 'Google পরিচয় যাচাই করা যায়নি। আবার চেষ্টা করুন।']);
        }
        $email = strtolower(trim($providerEmail));

        if (! $email) {
            return redirect()->route('user.login')
                ->withErrors(['email' => 'আপনার গুগল অ্যাকাউন্ট থেকে ইমেইল পাওয়া যায়নি।']);
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        // ---- Already registered: login ----
        if ($user) {
            if ((string) $user->google_id !== (string) $googleUser->getId()) {
                return redirect()->route('user.login')->withErrors(['email' => 'এই ইমেইলে আগে অ্যাকাউন্ট আছে। পাসওয়ার্ড দিয়ে লগইন করুন; প্রয়োজন হলে পাসওয়ার্ড রিসেট করুন।']);
            }
            if ($user->is_blocked) {
                return redirect()->route('user.login')->withErrors(['email' => 'অ্যাকাউন্টটি ব্লক করা হয়েছে।']);
            }
            $updates = [];

            if (! $user->google_id) {
                $updates['google_id'] = $googleUser->getId();
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now(); // Google already verified
            }
            if ($updates) {
                $user->forceFill($updates)->save();
            }

            Auth::guard('web')->login($user, true);
            request()->session()->regenerate();

            return redirect()->intended(route('user.home'));
        }

        // ---- New user: data session-e rakho ----
        session([
            'google_signup' => [
                'google_id' => $googleUser->getId(),
                'name' => $googleUser->getName() ?: $googleUser->getNickname(),
                'email' => $email,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ],
        ]);

        return redirect()->route('user.google.complete');
    }

    /**
     * Step 3a: Name + password set korar page.
     */
    public function showCompleteForm(): View|RedirectResponse
    {
        if (! session()->has('google_signup') || (int) session('google_signup.expires_at', 0) < now()->timestamp) {
            session()->forget('google_signup');
            return redirect()->route('user.login');
        }

        return view('user.auth.google-complete', [
            'googleSignup' => session('google_signup'),
        ]);
    }

    /**
     * Step 3b: User create koro.
     */
    public function storeComplete(Request $request): RedirectResponse
    {
        $googleSignup = session('google_signup');

        if (! $googleSignup || (int) ($googleSignup['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget('google_signup');
            return redirect()->route('user.login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/D'],
            'password' => ['required', 'string', 'confirmed', 'max:72', new \App\Support\PasswordBytes, Password::min(12)],
        ], [
            'name.required' => 'আপনার নাম লিখুন।',
            'phone.required' => 'আপনার মোবাইল নম্বর দিন।',
            'phone.regex' => 'সঠিক ১১ সংখ্যার বাংলাদেশি মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'password.required' => 'একটি পাসওয়ার্ড দিন।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ১২ অক্ষরের হতে হবে।',
            'password.confirmed' => 'পাসওয়ার্ড মিলছে না।',
        ]);

        // Race condition guard: ei majhe email-e keu register korle
        if (User::where('email', $googleSignup['email'])->exists()) {
            session()->forget('google_signup');

            return redirect()->route('user.login')
                ->withErrors(['email' => 'এই ইমেইল দিয়ে আগেই অ্যাকাউন্ট আছে, লগইন করুন।']);
        }

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'user_name' => generate_unique_username(User::class, $data['name']),
            'email' => $googleSignup['email'],
            'google_id' => $googleSignup['google_id'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ])->save();

        session()->forget('google_signup');

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return redirect()->route('user.home')
            ->with('status', 'অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে।');
    }
}
