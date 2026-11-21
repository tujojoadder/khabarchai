<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\NotificationDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index()
    {
        return view('admin.notifications', ['campaigns' => DB::table('notification_campaigns')->whereNotNull('admin_id')->latest('id')->paginate(15), 'ready' => NotificationDelivery::ready(), 'lastRun' => Cache::get('notifications:last-run'), 'deliveryCounts' => DB::table('push_deliveries')->selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status')]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['request_key' => ['required', 'uuid'], 'audience' => ['required', 'in:users,restaurants'], 'title' => ['required', 'string', 'max:120'], 'message' => ['required', 'string', 'max:500']]);
        DB::table('notification_campaigns')->insertOrIgnore(['event_key' => 'admin-'.$data['request_key'], 'audience' => $data['audience'], 'admin_id' => $r->user('admin')->id, 'title' => $data['title'], 'message' => $data['message'], 'max_recipient_id' => (int) ($data['audience'] === 'users' ? User::max('id') : Restaurant::max('id')), 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('admin.notifications')->with('success', 'বার্তা সংরক্ষিত হয়েছে। Cron ছোট দলে inbox ও push প্রস্তুত করবে।');
    }
}
