<?php

use App\Http\Controllers\User\AuthController;
use App\Http\Controllers\User\CartController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\FollowController;
use App\Http\Controllers\User\FoodController;
use App\Http\Controllers\User\GoogleController;
use App\Http\Controllers\User\HomeController;
use App\Http\Controllers\User\LocationController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\OrderController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\RatingController;
use App\Http\Controllers\User\ShopController;
use App\Http\Middleware\EnsureUserHasLocation;
use App\Http\Middleware\EnsureUserIsNotBlocked;
use Illuminate\Support\Facades\Route;

// "/" → user.home


Route::prefix('user')
    ->as('user.')
    ->group(function () {

        // =========================
        // Guest-only routes
        // =========================
        Route::middleware('guest:web')->group(function () {

            Route::get('/login', [AuthController::class, 'login'])->name('login');
            Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:account-login')->name('login.submit');

            // ---- Google (Socialite) ----
            Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])
                ->name('google.redirect');

            Route::get('/auth/google/callback', [GoogleController::class, 'callback'])
                ->name('google.callback');

            Route::get('/auth/google/complete', [GoogleController::class, 'showCompleteForm'])
                ->name('google.complete');

            Route::post('/auth/google/complete', [GoogleController::class, 'storeComplete'])
                ->middleware('throttle:6,1')
                ->name('google.complete.store');
        });

        // =========================
        // Authenticated user routes
        // =========================
        Route::middleware(['auth:web', 'auth.session', EnsureUserIsNotBlocked::class])->group(function () {

            // ---- Default location chhara-o access-joggo ----
            Route::post('/logout', [AuthController::class, 'destroy'])
                ->middleware(\App\Http\Middleware\RevokeBrowserPushOnLogout::class)
                ->name('logout');

            Route::post('/push-subscriptions',[\App\Http\Controllers\PushSubscriptionController::class,'store'])->defaults('pushRole','user')->middleware('throttle:12,1')->name('push.store');
            Route::delete('/push-subscriptions',[\App\Http\Controllers\PushSubscriptionController::class,'destroy'])->defaults('pushRole','user')->middleware('throttle:12,1')->name('push.destroy');

            Route::get('/location/setup', [LocationController::class, 'setup'])
                ->name('location.setup');

            // Notun location add ba purano location update (map-er Done button)
            Route::post('/locations', [LocationController::class, 'store'])
                ->name('locations.store');

            Route::post('/cart/buy-now', [CartController::class, 'buyNow'])
                ->middleware('throttle:30,1')
                ->name('cart.buy-now');
            // ---- Default location thaka lagbe ----
            Route::middleware(EnsureUserHasLocation::class)->group(function () {

                // Final name: user.home  (path: /user)
                Route::get('/', [HomeController::class, 'index'])
                    ->name('home');

                // Ajax (DataTable) for the home page food cards
                Route::get('/home/foods', [HomeController::class, 'foods'])
                    ->name('home.foods');

                // Explore ekhon Home-er vitore; purono /explore link home-e redirect hobe
                Route::get('/explore', fn () => redirect()->route('user.home', request()->query()))
                    ->name('explore');

                Route::get('/shop/{slug}', [ShopController::class, 'show'])
                    ->name('shop.show');

                Route::get('/following', [FollowController::class, 'index'])
                    ->name('following');

                Route::post('/shop/{slug}/follow', [FollowController::class, 'toggle'])
                    ->middleware('throttle:30,1')
                    ->name('shop.follow');

                Route::post('/shop/{slug}/rate', [RatingController::class, 'store'])
                    ->middleware('throttle:10,1')
                    ->name('shop.rate');

                Route::delete('/shop/{slug}/rate', [RatingController::class, 'destroy'])
                    ->middleware('throttle:10,1')
                    ->name('shop.rate.destroy');

                Route::get('/food/{id}', [FoodController::class, 'show'])
                    ->whereNumber('id')->name('food.show');

                /* cart */
                Route::get('/cart', [CartController::class, 'index'])->name('cart');
                Route::post('/cart', [CartController::class, 'store'])
                    ->middleware('throttle:30,1')
                    ->name('cart.store');
                Route::patch('/cart/{cart}', [CartController::class, 'update'])
                    ->middleware('throttle:60,1')
                    ->name('cart.update');
                Route::delete('/cart/{cart}', [CartController::class, 'destroy'])->name('cart.destroy');

                // Item-wise payment: ekta cart item-er jonno ekta checkout
                Route::get('/checkout/{cart}', [CheckoutController::class, 'index'])->name('checkout');
                Route::post('/checkout/{cart}', [CheckoutController::class, 'store'])
                    ->middleware('throttle:10,1')
                    ->name('checkout.store');

                Route::get('/order-success/{id}', [OrderController::class, 'success'])
                    ->whereNumber('id')->name('order.success');

                Route::get('/orders', [OrderController::class, 'index'])
                    ->name('orders');

                Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:6,1')->name('profile.update');
                Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
                Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
                Route::get('/profile', [ProfileController::class, 'index'])
                    ->name('profile');

                // Dropdown theke ekdhakkay location "selected" kora (map lagbe na)
                Route::post('/locations/{id}/default', [LocationController::class, 'setDefault'])
                    ->whereNumber('id')->name('locations.default');
            });
        });
    });
