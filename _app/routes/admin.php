<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FoodListingController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SupportController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        // =========================
        // Guest-only routes
        // =========================
        Route::middleware('guest:admin')->group(function () {

            Route::get('/login', [AuthController::class, 'create'])
                ->name('login');

            Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:account-login')
                ->name('login.submit');

            Route::get('/forgot-password', fn () => redirect()->route('account.password.request', 'admin'))
                ->name('password.request');
        });

        // =========================
        // Authenticated Admin routes
        // =========================
        Route::middleware(['auth:admin', 'auth.session', \App\Http\Middleware\EnsureAdminAccess::class])->group(function () {

            Route::get('/workspace', [\App\Http\Controllers\Admin\StaffController::class, 'workspace'])->name('workspace');
            Route::get('/notifications',[\App\Http\Controllers\Admin\NotificationController::class,'index'])->name('notifications');
            Route::post('/notifications',[\App\Http\Controllers\Admin\NotificationController::class,'store'])->middleware('throttle:3,1')->name('notifications.store');
            Route::get('/staff', [\App\Http\Controllers\Admin\StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/create', [\App\Http\Controllers\Admin\StaffController::class, 'create'])->name('staff.create');
            Route::post('/staff', [\App\Http\Controllers\Admin\StaffController::class, 'store'])->middleware('throttle:10,1')->name('staff.store');
            Route::get('/staff/{staff}/edit', [\App\Http\Controllers\Admin\StaffController::class, 'edit'])->whereNumber('staff')->name('staff.edit');
            Route::put('/staff/{staff}', [\App\Http\Controllers\Admin\StaffController::class, 'update'])->whereNumber('staff')->middleware('throttle:20,1')->name('staff.update');
            Route::delete('/staff/{staff}', [\App\Http\Controllers\Admin\StaffController::class, 'destroy'])->whereNumber('staff')->middleware('throttle:10,1')->name('staff.destroy');

            // Logout
            Route::post('/logout', [AuthController::class, 'destroy'])
                ->name('logout');

            Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
            Route::put('/profile', [AccountController::class, 'update'])->middleware('throttle:6,1')->name('profile.update');
            Route::get('/search', [AccountController::class, 'search'])->name('search');
            Route::get('/support', [SupportController::class, 'index'])->name('support');
            Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
            Route::put('/support/{ticket}', [SupportController::class, 'update'])->middleware('throttle:30,1')->name('support.update');
            // Dashboard
            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            // =========================
            // Restaurant Management
            // IMPORTANT: create route must be before {restaurant}
            // =========================

            // List all restaurants
            Route::get('/restaurants', [RestaurantController::class, 'index'])
                ->name('restaurants');

            // Show create restaurant form
            Route::get('/restaurants/create', [RestaurantController::class, 'create'])
                ->name('restaurants.create');

            // Store new restaurant
            Route::post('/restaurants', [RestaurantController::class, 'store'])
                ->name('restaurants.store');

            // Show restaurant details
            Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show'])
                ->whereNumber('restaurant')
                ->name('restaurants.show');

            // Approve restaurant
            Route::post('/restaurants/{restaurant}/approve', [RestaurantController::class, 'approve'])
                ->whereNumber('restaurant')
                ->name('restaurants.approve');

            // Reject restaurant
            Route::post('/restaurants/{restaurant}/reject', [RestaurantController::class, 'reject'])
                ->whereNumber('restaurant')
                ->name('restaurants.reject');

            // Block or unblock restaurant
            Route::post('/restaurants/{restaurant}/toggle-block', [RestaurantController::class, 'toggleBlock'])
                ->whereNumber('restaurant')
                ->name('restaurants.toggle-block');

            // Delete restaurant
            Route::delete('/restaurants/{restaurant}', [RestaurantController::class, 'destroy'])
                ->whereNumber('restaurant')
                ->name('restaurants.destroy');

            // =========================
            // Customer Management
            // =========================

            Route::get('/customers', [CustomerController::class, 'index'])
                ->name('customers');

            Route::get('/customers/{user}', [CustomerController::class, 'show'])
                ->whereNumber('user')
                ->name('customers.show');

            Route::post('/customers/{user}/toggle-block', [CustomerController::class, 'toggleBlock'])
                ->whereNumber('user')
                ->middleware('throttle:60,1')
                ->name('customers.toggle-block');

            Route::delete('/customers/{user}', [CustomerController::class, 'destroy'])
                ->whereNumber('user')
                ->middleware('throttle:30,1')
                ->name('customers.destroy');

            // =========================
            // Food Listings
            // =========================

            Route::get('/food-listings', [FoodListingController::class, 'index'])
                ->name('food-listings');

            Route::get('/food-listings/{listing}', [FoodListingController::class, 'show'])
                ->whereNumber('listing')
                ->name('food-listings.show');

            Route::delete('/food-listings/{listing}', [FoodListingController::class, 'destroy'])
                ->whereNumber('listing')
                ->middleware('throttle:30,1')
                ->name('food-listings.destroy');

            // =========================
            // Orders
            // =========================
            Route::get('/orders', [OrderController::class, 'index'])
                ->name('orders');

            Route::get('/orders/{order}', [OrderController::class, 'show'])
                ->whereNumber('order')
                ->name('orders.show');

            Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])
                ->whereNumber('order')
                ->name('orders.invoice');

            Route::post('/orders/{order}/refund', [OrderController::class, 'markRefunded'])
                ->whereNumber('order')
                ->middleware('throttle:30,1')
                ->name('orders.refund');

            Route::delete('/orders/{order}/refund', [OrderController::class, 'undoRefund'])
                ->whereNumber('order')
                ->middleware('throttle:30,1')
                ->name('orders.refund.undo');

            // =========================
            // Payouts
            // =========================

            Route::prefix('payouts')->group(function () {
                Route::get('/', [PayoutController::class, 'index'])->name('payouts');                       // admin.payouts
                Route::post('/generate', [PayoutController::class, 'generate'])->name('payouts.generate');  // admin.payouts.generate
                Route::get('/{payout}', [PayoutController::class, 'show'])->name('payouts.show');           // admin.payouts.show
                Route::post('/{payout}/paid', [PayoutController::class, 'markPaid'])->name('payouts.paid'); // admin.payouts.paid
                Route::post('/{payout}/unpaid', [PayoutController::class, 'undoPaid'])->name('payouts.unpaid'); // admin.payouts.unpaid
            });

            // =========================
            // Reports
            // =========================

            Route::get('/reports', [ReportController::class, 'index'])
                ->name('reports');

            // =========================
            // Settings
            // =========================

            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('/settings', [SettingController::class, 'index'])
                ->name('settings');

            // =========================
            // Location AJAX routes
            // =========================

            Route::get('/locations/districts/{division}', [LocationController::class, 'districts'])
                ->name('locations.districts');

            Route::get('/locations/upazilas/{district}', [LocationController::class, 'upazilas'])
                ->name('locations.upazilas');
        });
    });
