<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NotificationsDisabled
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->is('user/notifications', 'user/notifications/*', 'restaurant/notification', 'restaurant/notifications/*', 'admin/notifications', 'admin/notifications/*', 'user/push-subscriptions', 'restaurant/push-subscriptions'), 404);
        return $next($request);
    }
}
