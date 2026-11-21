<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the user login form.
     * Route: GET /user/login (user.login)
     */
    public function login(): View
    {
        return view('user.auth.login');
    }

    /**
     * Handle a user login attempt.
     * Route: POST /user/login (user.login.submit)
     */
    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => strtolower(trim($email))]);
        }
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::guard('web')->attempt(array_merge($credentials, ['is_blocked' => false]), $remember)) {
            throw ValidationException::withMessages([
                'email' => 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।',
            ]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('user.home'))
            ->with('status', 'আপনি সফলভাবে লগইন করেছেন।');
    }

    /**
     * Log the user out.
     * Route: POST /user/logout (user.logout)
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('user.login')
            ->with('status', 'আপনি লগআউট হয়ে গেছেন।');
    }
}
