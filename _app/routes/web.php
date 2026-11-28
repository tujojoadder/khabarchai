<?php

use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\SslCommerzPaymentController;
use App\Http\Controllers\SupportImageController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

/* Route::get('/', function () {
    return view('welcome');
});
 */

// SSLCommerz payment callbacks
Route::post('/success', [SslCommerzPaymentController::class, 'success'])
    ->middleware('throttle:payment-callback')->name('sslcommerz.success');

Route::post('/fail', [SslCommerzPaymentController::class, 'fail'])
    ->middleware('throttle:payment-callback')->name('sslcommerz.fail');

Route::post('/cancel', [SslCommerzPaymentController::class, 'cancel'])
    ->middleware('throttle:payment-callback')->name('sslcommerz.cancel');

Route::post('/ipn', [SslCommerzPaymentController::class, 'ipn'])
    ->middleware('throttle:payment-callback')->name('sslcommerz.ipn');

Route::get('/support-image/{ticket}', [SupportImageController::class, 'show'])->whereNumber('ticket')->name('support.image');

Route::prefix('account/{role}')->where(['role' => 'user|restaurant|admin'])->group(function () {
    Route::get('/forgot-password', [AccountController::class, 'forgot'])->name('account.password.request');
    Route::post('/forgot-password', [AccountController::class, 'send'])->middleware('throttle:3,1')->name('account.password.email');
    Route::get('/reset-password/{token}', [AccountController::class, 'form'])->name('account.password.reset');
    Route::post('/reset-password', [AccountController::class, 'reset'])->middleware('throttle:6,1')->name('account.password.update');
});
Route::middleware('guest:web')->group(function () {
    Route::get('/user/register', [AccountController::class, 'registerForm'])->name('user.register');
    Route::post('/user/register', [AccountController::class, 'register'])->middleware('throttle:3,1')->name('user.register.store');
});




// Public introduction only; food discovery requires login and a default location.
Route::get('/', [\App\Http\Controllers\PublicCatalogController::class, 'home'])->name('public.home');
Route::get('/sitemap.xml', [\App\Http\Controllers\PublicCatalogController::class, 'sitemap'])->name('public.sitemap');

// Hard-coded bilingual policy pages (no database).
Route::view('/terms-and-conditions', 'public.policies.terms')->name('policy.terms');
Route::view('/return-refund-policy', 'public.policies.refund')->name('policy.refund');
Route::view('/privacy-policy', 'public.policies.privacy')->name('policy.privacy');
Route::view('/delivery-policy', 'public.policies.delivery')->name('policy.delivery');

// Fixed maintenance commands; admin session, CSRF and rate limiting required.
Route::middleware(['auth:admin', 'auth.session', \App\Http\Middleware\EnsureAdminAccess::class])->group(function () {
    Route::get('/admin/maintenance/cache', [\App\Http\Controllers\Admin\CacheMaintenanceController::class, 'index'])->name('admin.cache.index');
    Route::post('/admin/maintenance/cache', [\App\Http\Controllers\Admin\CacheMaintenanceController::class, 'update'])->middleware('throttle:2,1')->name('admin.cache.update');
});

// Browser shortcuts are restricted to full admins, including direct requests.
Route::middleware(['auth:admin', 'auth.session', \App\Http\Middleware\EnsureAdminAccess::class, \App\Http\Middleware\SameOriginMaintenance::class, 'throttle:6,1'])->group(function () {
    Route::get('/migrate', function () {
        $exit = Artisan::call('migrate', ['--force' => true]);
        return response(Artisan::output(), $exit === 0 ? 200 : 500)
            ->header('Content-Type', 'text/plain; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    })->name('admin.maintenance.migrate');

    Route::get('/optimize-clear', function () {
        $exit = Artisan::call('optimize:clear');
        return response(Artisan::output(), $exit === 0 ? 200 : 500)
            ->header('Content-Type', 'text/plain; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    })->name('admin.maintenance.optimize-clear');

    Route::get('/view-cache', function () {
        $exit = Artisan::call('view:cache');
        return response(Artisan::output(), $exit === 0 ? 200 : 500)
            ->header('Content-Type', 'text/plain; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    })->name('admin.maintenance.view-cache');
});

// Keep session-aware application navigation on unmatched URLs for guests and signed-in accounts.
Route::fallback(fn() => abort(404))->name('errors.not-found');
