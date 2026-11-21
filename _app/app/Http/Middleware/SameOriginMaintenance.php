<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SameOriginMaintenance
{
    public function handle(Request $request, Closure $next)
    {
        // Avoid cross-site links, image requests and speculative prefetch executing commands.
        abort_if(in_array(strtolower($request->header('Sec-Fetch-Site', '')), ['cross-site', 'same-site'], true), 403);
        abort_if(str_contains(strtolower($request->header('Purpose', '').' '.$request->header('Sec-Purpose', '')), 'prefetch'), 403);

        return $next($request);
    }
}
