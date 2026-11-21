<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        return view('user.notifications', ['notifications' => DB::table('user_notifications')->where('user_id', $r->user('web')->id)->orderByDesc('id')->simplePaginate(25)->through(function($n){if(!$n->action_path&&str_starts_with($n->event_key,'order-'))$n->action_path='/user/orders';return $n;})]);
    }

    public function read(Request $r)
    {
        DB::table('user_notifications')->where('user_id', $r->user('web')->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'সব নোটিফিকেশন পঠিত হয়েছে।');
    }
}
