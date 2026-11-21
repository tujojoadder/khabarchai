<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
            Route::middleware('web')
                ->group(base_path('routes/user.php'));
            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
            Route::middleware('web')
                ->group(base_path('routes/restaurant.php'));
            Route::middleware('web')
                ->group(base_path('routes/restaurant_ajax.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('account-login', function (Request $request) {
            $email = $request->input('email');
            $identity = $request->segment(1).'|'.(is_string($email) ? strtolower(trim($email)) : 'invalid');
            $key = hash_hmac('sha256', $identity, (string) config('app.key'));
            return [
                Limit::perMinute(6)->by('login-ip:'.$request->ip()),
                Limit::perMinutes(15, 30)->by('login-account:'.$key),
            ];
        });
        RateLimiter::for('payment-callback', function (Request $request) {
            $transaction = $request->input('tran_id');
            $key = is_string($transaction) && strlen($transaction) <= 30 ? $transaction : 'invalid:'.$request->ip();
            return [
                Limit::perMinute($request->is('ipn') ? 1000 : 120)->by('callback-ip:'.$request->ip()),
                Limit::perMinute(30)->by('callback-transaction:'.hash('sha256', $key)),
            ];
        });
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
