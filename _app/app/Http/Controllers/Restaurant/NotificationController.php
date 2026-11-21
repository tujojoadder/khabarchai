<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        return view('restaurant.notification.index', ['notifications' => DB::table('restaurant_notifications')->where('restaurant_id', $r->user('restaurant')->id)->orderByDesc('id')->simplePaginate(25)->through(function($n){$n->action_path=$n->action_path?:match($n->type){'new_order'=>'/restaurant/orders','payout_update'=>'/restaurant/payouts','listing_alert'=>'/restaurant/food-listings',default=>null};return $n;}), 'shop' => $r->user('restaurant')]);
    }

    public function read(Request $r)
    {
        DB::table('restaurant_notifications')->where('restaurant_id', $r->user('restaurant')->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'সব নোটিফিকেশন পঠিত হিসেবে চিহ্নিত হয়েছে।');
    }

    public function preferences(Request $r)
    {
        $r->validate(['preferences' => ['nullable', 'array'], 'preferences.*' => ['boolean']]);
        $prefs = [];
        foreach (['new_order', 'payout_update', 'listing_alert'] as $key) {
            $prefs[$key] = $r->boolean('preferences.'.$key);
        }
        $r->user('restaurant')->forceFill(['notification_preferences' => $prefs])->save();

        return back()->with('success', 'নোটিফিকেশন পছন্দ সংরক্ষিত হয়েছে।');
    }
}
