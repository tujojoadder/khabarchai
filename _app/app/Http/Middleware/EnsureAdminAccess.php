<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user('admin');
        if ($admin && ! $admin->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json(['message' => 'এই staff account বন্ধ আছে।', 'auth_required' => true, 'redirect' => route('admin.login')], 403);
            }

            return redirect()->route('admin.login')->withErrors(['email' => 'এই staff account বন্ধ আছে।']);
        }
        abort_unless(AdminAccess::allowsRoute($admin, $request->route()?->getName()), 403, 'এই কাজের অনুমতি দেওয়া হয়নি।');

        return $next($request);
    }
}
