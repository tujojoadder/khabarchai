<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin kono customer-ke block korle tar cholte thaka session-o sathe sathe bondho hobe.
 */
class EnsureUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && $user->is_blocked) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'আপনার অ্যাকাউন্টটি ব্লক করা হয়েছে।', 'redirect' => route('user.login'), 'auth_required' => true], 403);
            }

            return redirect()->route('user.login')
                ->withErrors(['email' => 'আপনার অ্যাকাউন্টটি ব্লক করা হয়েছে। সহায়তার জন্য যোগাযোগ করুন।']);
        }

        return $next($request);
    }
}
