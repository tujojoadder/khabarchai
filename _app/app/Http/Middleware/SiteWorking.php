<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SiteWorking
{
    public function handle(Request $request, Closure $next)
    {
        // Payment callbacks and admin maintenance must remain available.
        if (! config('app.is_working') || ! $request->is('/', 'user', 'user/*', 'restaurant', 'restaurant/*', 'account/user/*', 'account/restaurant/*', 'api/user', 'api/user/*')) {
            return $next($request);
        }

        $message = 'ওয়েবসাইটে কাজ চলছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
        $response = $request->expectsJson()
            ? response()->json(['message' => $message, 'maintenance' => true], 503)
            : response()->view('maintenance.working', [], 503);

        return $response->header('Retry-After', '300')->header('Cache-Control', 'private, no-store');
    }
}
