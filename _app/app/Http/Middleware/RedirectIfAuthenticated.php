<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                if ($guard === 'admin') {
                    return redirect()->route(\App\Support\AdminAccess::homeRoute(Auth::guard('admin')->user()));
                }

                if ($guard === 'restaurant') {
                    return redirect()->route('restaurant.dashboard');
                }

                return redirect()->route('user.home');
            }
        }

        return $next($request);
    }
}
