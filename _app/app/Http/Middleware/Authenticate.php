<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        if ($request->is('admin', 'admin/*') || $request->routeIs('admin.*')) {
            return route('admin.login');
        }

        if ($request->is('restaurant', 'restaurant/*')) {
            return route('restaurant.login');
        }

        return route('user.login');
    }
}
