<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\PushTransport::class, \App\Services\WebPushTransport::class);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        if (app()->environment('production')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
        // User panel-er sob view-te
        // $userLocations, $defaultLocation ar $cartCount pathao
        View::composer('user.*', function ($view) {

            // User panel-er pagination ekhon brand style e dekhabe
            Paginator::defaultView('user.pagination.brand');
            Paginator::defaultSimpleView('pagination::simple-bootstrap-5');

            $req = request();

            if (Auth::guard('web')->check()) {

                $user = Auth::guard('web')->user();

                // User locations
                if (! $req->attributes->has('user_locations')) {
                    $req->attributes->set('user_locations', $user->locations()->orderByDesc('is_default')->limit(20)->get());
                }
                $locations = $req->attributes->get('user_locations');

                $view->with('userLocations', $locations)
                    ->with(
                        'defaultLocation',
                        $locations->firstWhere('is_default', true)
                    );

                // Cart count
                if (! $req->attributes->has('cart_count')) {

                    $req->attributes->set(
                        'cart_count',
                        $user->cartItems()
                            ->whereHas('foodListing')
                            ->count()
                    );
                }

                $view->with(
                    'cartCount',
                    $req->attributes->get('cart_count')
                );
            } else {

                // Guest user
                $view->with('cartCount', 0);
            }
        });
    }
}
