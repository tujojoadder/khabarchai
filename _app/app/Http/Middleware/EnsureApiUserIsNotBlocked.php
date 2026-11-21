<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureApiUserIsNotBlocked
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && ! $request->user()->is_blocked, 403, 'অ্যাকাউন্টটি এখন ব্যবহার করা যাচ্ছে না।');
        return $next($request);
    }
}
