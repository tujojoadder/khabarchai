<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountResetPassword;
use App\Support\MailDiagnostics;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    private function broker(string $role): string
    {
        return ['user' => 'users', 'restaurant' => 'restaurants', 'admin' => 'admins'][$role] ?? abort(404);
    }

    public function forgot(string $role)
    {
        $this->broker($role);

        return view('auth.forgot', ['role' => $role]);
    }

    public function send(Request $r, string $role)
    {
        $broker = $this->broker($role);
        if (is_string($r->input('email'))) {
            $r->merge(['email' => strtolower(trim($r->input('email')))]);
        }
        $data = $r->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        try {
            $status = Password::broker($broker)->sendResetLink($data, fn ($user, $token) => $user->notify(new AccountResetPassword($role, $token)));
        } catch (\Throwable $e) {
            Log::warning('Password reset delivery failed', array_merge(['role' => $role], MailDiagnostics::context($e)));

            return back()->withInput($r->only('email'))->withErrors(['email' => 'ইমেইল পাঠানো যাচ্ছে না। কিছুক্ষণ পরে চেষ্টা করুন অথবা সাপোর্টে জানান।']);
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'একটি লিংক ইতিমধ্যে পাঠানো হয়েছে। একটু পরে আবার চেষ্টা করুন।']);
        }

        return back()->with('status', 'অ্যাকাউন্টটি থাকলে পাসওয়ার্ড পরিবর্তনের লিংক পাঠানো হয়েছে।');
    }

    public function form(Request $r, string $role, string $token)
    {
        $this->broker($role);

        abort_unless(is_string($r->query('email', '')) && strlen($r->query('email', '')) <= 255, 400);

        return view('auth.reset', ['role' => $role, 'token' => $token, 'email' => $r->query('email', '')]);
    }

    public function reset(Request $r, string $role)
    {
        $broker = $this->broker($role);
        if (is_string($r->input('email'))) {
            $r->merge(['email' => strtolower(trim($r->input('email')))]);
        }
        $data = $r->validate(['token' => ['required', 'string', 'max:255'], 'email' => ['required', 'string', 'email', 'max:255'], 'password' => ['required', 'string', 'min:12', 'max:72', new \App\Support\PasswordBytes, 'confirmed']]);
        $status = Password::broker($broker)->reset($data, function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'লিংকটি ভুল বা মেয়াদ শেষ। আবার অনুরোধ করুন।']);
        }

        return redirect()->route($role.'.login')->with('status', 'পাসওয়ার্ড পরিবর্তিত হয়েছে। লগইন করুন।');
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $r)
    {
        $data = $r->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'phone' => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'], 'password' => ['required', 'string', 'min:12', 'max:72', new \App\Support\PasswordBytes, 'confirmed']]);
        $data['email'] = strtolower($data['email']);
        $data['password'] = Hash::make($data['password']);
        $data['user_name'] = 'user-'.Str::lower(Str::random(20));
        $user = User::create($data);
        Auth::guard('web')->login($user);
        $r->session()->regenerate();

        return redirect()->route('user.location.setup');
    }
}
