<?php

namespace App\Http\Middleware;

use App\Models\PushSubscription;
use Closure;
use Illuminate\Http\Request;

class RevokeBrowserPushOnLogout
{
    public function handle(Request $r, Closure $next)
    {
        $role = $r->routeIs('restaurant.logout') ? 'restaurant' : 'user';
        $actor = $r->user($role === 'user' ? 'web' : 'restaurant');
        $hash = $r->session()->get('push_endpoint_hash.'.$role);
        if ($actor && $hash) {
            PushSubscription::where('role', $role)->where('actor_id', $actor->id)->where('endpoint_hash', $hash)->delete();
        }

        return $next($r);
    }
}
