<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserHasLocation
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web');

        if ($user && ! $user->locations()->where('is_default', true)->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'location_required'], 409);
            }

            return redirect()->route('user.location.setup');
        }

        return $next($request);
    }
}
