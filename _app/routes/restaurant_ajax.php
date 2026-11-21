<?php

use App\Http\Controllers\Restaurant\Ajax\ProfileImageController;
use Illuminate\Support\Facades\Route;

Route::prefix('restaurant/ajax')
    ->as('restaurant.ajax.')
    ->middleware(['auth:restaurant', 'auth.session', \App\Http\Middleware\EnsureRestaurantIsNotBlocked::class])
    ->group(function () {

        Route::post('/profile/logo', [ProfileImageController::class, 'logo'])
            ->middleware('throttle:10,1')
            ->name('profile.logo');

        Route::post('/profile/cover', [ProfileImageController::class, 'cover'])
            ->middleware('throttle:10,1')
            ->name('profile.cover');
    });
