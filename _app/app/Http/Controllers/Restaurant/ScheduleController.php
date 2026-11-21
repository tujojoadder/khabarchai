<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function availability(Request $request)
    {
        $data = $request->validate(['accepting_orders' => ['required', 'boolean']]);
        $request->user('restaurant')->forceFill(['accepting_orders' => $data['accepting_orders']])->save();

        return response()->json(['accepting_orders' => (bool) $data['accepting_orders'], 'message' => $data['accepting_orders'] ? 'নতুন অর্ডার গ্রহণ চালু হয়েছে।' : 'নতুন অর্ডার গ্রহণ বন্ধ হয়েছে। আগের অর্ডার অপরিবর্তিত।']);
    }

    public function index(Request $r)
    {
        return view('restaurant.schedule.index', ['shop' => $r->user('restaurant')]);
    }

    public function update(Request $r)
    {
        $data = $r->validate(['accepting_orders' => ['required', 'boolean'], 'days' => ['required', 'array', 'size:7'],
            'days.*.enabled' => ['required', 'boolean'], 'days.*.open' => ['required', 'date_format:H:i'], 'days.*.close' => ['required', 'date_format:H:i'],
            'default_pickup_start' => ['required', 'date_format:H:i'], 'default_pickup_end' => ['required', 'date_format:H:i', 'after:default_pickup_start']]);
        foreach ($data['days'] as $day => $entry) {
            if (! in_array((string) $day, array_map('strval', range(0, 6)), true) || ($entry['enabled'] && $entry['close'] <= $entry['open'])) {
                return back()->withInput()->withErrors(['days' => 'প্রতিদিনের বন্ধের সময় খোলার সময়ের পরে দিন।']);
            }
        }
        $r->user('restaurant')->forceFill(['accepting_orders' => $data['accepting_orders'], 'weekly_schedule' => array_map(fn ($d) => ['enabled' => (bool) $d['enabled'], 'open' => $d['open'], 'close' => $d['close']], $data['days']), 'default_pickup_start' => $data['default_pickup_start'], 'default_pickup_end' => $data['default_pickup_end']])->save();

        return back()->with('success', 'সময়সূচি সংরক্ষিত হয়েছে। পুরোনো অর্ডার অপরিবর্তিত।');
    }
}
