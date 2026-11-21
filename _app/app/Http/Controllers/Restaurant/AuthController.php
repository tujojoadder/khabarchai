<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the restaurant login form.
     * Route: GET /restaurant/login (restaurant.login)
     */
    public function login(): View
    {
        return view('restaurant.auth.login');
    }

    /**
     * Handle a restaurant login attempt.
     * Route: POST /restaurant/login (restaurant.login.submit)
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

        if (! Auth::guard('restaurant')->attempt(array_merge($credentials, ['is_blocked' => false]), $remember)) {
            throw ValidationException::withMessages([
                'email' => 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।',
            ])->errorBag('login');
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('restaurant.dashboard'))
            ->with('status', 'আপনি সফলভাবে লগইন করেছেন।');
    }

    /**
     * Log the restaurant out.
     * Route: POST /restaurant/logout (restaurant.logout)
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('restaurant')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('restaurant.login')
            ->with('status', 'আপনি লগআউট হয়ে গেছেন।');
    }

    /**
     * Show the "reset password" form.
     * Route: GET /restaurant/reset-password (restaurant.auth.reset-password)
     */
    public function resetPassword(): View
    {
        return view('restaurant.auth.reset-password');
    }
}
