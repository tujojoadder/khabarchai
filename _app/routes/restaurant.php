<?php

use App\Http\Controllers\Restaurant\AuthController;
use App\Http\Controllers\Restaurant\DashboardController;
use App\Http\Controllers\Restaurant\FoodListingController;
use App\Http\Controllers\Restaurant\NotificationController;
use App\Http\Controllers\Restaurant\OrderController;
use App\Http\Controllers\Restaurant\PayoutController;
use App\Http\Controllers\Restaurant\ProfileController;
use App\Http\Controllers\Restaurant\SupportController;
use App\Http\Middleware\EnsureRestaurantIsNotBlocked;
use Illuminate\Support\Facades\Route;

Route::prefix('restaurant')->as('restaurant.')->group(function () {

    // =========================
    // Guest-only routes
    // =========================
    Route::middleware('guest:restaurant')->group(function () {

        Route::get('/login', [AuthController::class, 'login'])
            ->name('login');

        Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:account-login')
            ->name('login.submit');

        Route::get('/reset-password', fn () => redirect()->route('account.password.request', 'restaurant'))
            ->name('auth.reset-password');
    });

    // =========================
    // Authenticated Restaurant routes
    // =========================
    Route::middleware(['auth:restaurant', 'auth.session', EnsureRestaurantIsNotBlocked::class])->group(function () {

        Route::post('/logout', [AuthController::class, 'destroy'])
            ->middleware(\App\Http\Middleware\RevokeBrowserPushOnLogout::class)
            ->name('logout');

        Route::post('/push-subscriptions',[\App\Http\Controllers\PushSubscriptionController::class,'store'])->defaults('pushRole','restaurant')->middleware('throttle:12,1')->name('push.store');
        Route::delete('/push-subscriptions',[\App\Http\Controllers\PushSubscriptionController::class,'destroy'])->defaults('pushRole','restaurant')->middleware('throttle:12,1')->name('push.destroy');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/orders', [OrderController::class, 'index'])
            ->name('order.index');

        // Pickup code mile gele order 'collected' kora
        Route::post('/orders/collect', [OrderController::class, 'collect'])->middleware('throttle:20,1')
            ->name('order.collect');

        // Handles BOTH the normal page load AND the DataTable's own AJAX
        // redraw requests — same route, Yajra detects ajax() automatically.
        Route::get('/food-listings', [FoodListingController::class, 'index'])
            ->name('food-listing.index');

        Route::get('/food-listings/create', [FoodListingController::class, 'create'])
            ->name('food-listings.create');

        Route::post('/food-listings', [FoodListingController::class, 'store'])
            ->name('food-listings.store');

        Route::delete('/food-listings/{listing}', [FoodListingController::class, 'destroy'])->name('food-listing.destroy');

        Route::get('/payouts', [PayoutController::class, 'index'])
            ->name('payout.index');

        Route::post('/payouts/withdraw', [PayoutController::class, 'withdraw'])
            ->name('payouts.withdraw');

        Route::post('/notifications/mark-all-read', [NotificationController::class, 'read'])->name('notifications.read');
        Route::post('/notifications/preferences', [NotificationController::class, 'preferences'])->name('notifications.preferences');

        Route::get('/profile', [ProfileController::class, 'index'])
            ->name('profile.index');

        Route::post('/profile', [ProfileController::class, 'update'])
            ->middleware('throttle:20,1')->name('profile.update');

        Route::post('/profile/payout', [ProfileController::class, 'updatePayout'])
            ->middleware('throttle:5,1')->name('profile.payout');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
            ->middleware('throttle:5,1')->name('profile.password');

        Route::view('/faq', 'restaurant.faq')->name('faq');

        Route::get('/support', [SupportController::class, 'index'])
            ->name('support.index');

        Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->middleware('throttle:10,1')->name('support.reply');

        Route::post('/support', [SupportController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('support.store');

        Route::get('/notification', [NotificationController::class, 'index'])
            ->name('notification.index');
    });
});
