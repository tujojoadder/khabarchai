<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin kono restaurant-ke block korle tar cholte thaka session-o sathe sathe bondho hobe.
 */
class EnsureRestaurantIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = Auth::guard('restaurant')->user();

        if ($restaurant && $restaurant->is_blocked) {
            Auth::guard('restaurant')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'আপনার রেস্টুরেন্ট অ্যাকাউন্টটি ব্লক করা হয়েছে।', 'redirect' => route('restaurant.login'), 'auth_required' => true], 403);
            }

            return redirect()->route('restaurant.login')
                ->withErrors(['email' => 'আপনার রেস্টুরেন্ট অ্যাকাউন্টটি ব্লক করা হয়েছে। সহায়তার জন্য যোগাযোগ করুন।'], 'login');
        }

        return $next($request);
    }
}
