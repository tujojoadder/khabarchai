<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the admin login form.
     * Route: GET /admin/login (admin.login)
     */
    public function create(): View
    {
        return view('admin.auth.login');
    }

    /**
     * Handle an admin login attempt.
     * Route: POST /admin/login (admin.login.submit)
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

        if (! Auth::guard('admin')->attempt(array_merge($credentials, ['is_active' => true]), $remember)) {
            throw ValidationException::withMessages([
                'email' => 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।',
            ]);
        }

        $request->session()->regenerate();

        if (! $request->user('admin')->is_super_admin) {
            $request->session()->forget('url.intended');
            return redirect()->route('admin.workspace')->with('status', 'আপনি সফলভাবে লগইন করেছেন।');
        }

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('status', 'আপনি সফলভাবে লগইন করেছেন।');
    }

    /**
     * Log the admin out.
     * Route: POST /admin/logout (admin.logout)
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('status', 'আপনি লগআউট হয়ে গেছেন।');
    }

    /**
     * Show the "forgot password" request form.
     * Wire /admin/forgot-password to this method instead of create()
     * if the routes/admin.php mapping was meant to be separate.
     */
    public function showForgotPasswordForm(): View
    {
        return view('admin.auth.forgot-password');
    }
}
