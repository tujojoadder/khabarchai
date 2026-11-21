<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class RequestSafety
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('draw')) {
            $request->merge(['length' => max(1, min(100, (int) $request->input('length', 25))), 'start' => max(0, (int) $request->input('start', 0))]);
        }
        if (app()->environment('production') && ! $request->isSecure()) {
            $url = parse_url((string) config('app.url'));
            abort_unless(($url['scheme'] ?? '') === 'https' && ! empty($url['host']), 503, 'HTTPS configuration required.');
            $origin = 'https://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
            // Keep the callback POST body while upgrading to the configured, trusted HTTPS host.
            $response = redirect()->away($origin.$request->getRequestUri(), 307);
        } else {
            $response = $next($request);
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', $request->is('account/*') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->is('admin', 'admin/*', 'restaurant', 'restaurant/*', 'user', 'user/*', 'account/*', 'support-image/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        return $response;
    }
}
