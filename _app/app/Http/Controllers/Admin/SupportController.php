<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportController extends Controller
{
    public function index(Request $r)
    {
        $filters = \App\Support\SupportFilters::validated($r);

        return view('admin.support.index', [
            'counts' => SupportRequest::selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
            'filters' => $filters,
            'categories' => \App\Http\Controllers\Restaurant\SupportController::CATEGORIES,
            'tickets' => \App\Support\SupportFilters::apply(SupportRequest::with('restaurant')->withCount('messages'), $filters, true)
                ->orderByDesc('is_urgent')->orderByDesc('updated_at')->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(SupportRequest $ticket)
    {
        return view('shared.support-thread', ['ticket' => $ticket, 'messages' => $ticket->messages()->paginate(30), 'role' => 'admin']);
    }

    public function update(Request $r, SupportRequest $ticket)
    {
        $data = $r->validate(['status' => ['required', 'in:open,in_progress,resolved'], 'admin_reply' => ['required', 'string', 'min:2', 'max:2000']]);
        DB::transaction(function () use ($ticket, $data, $r) {
            $t = SupportRequest::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $t->fill($data);
            $t->replied_at = now();
            $t->save();
            $t->messages()->create(['sender_type' => 'admin', 'sender_id' => $r->user('admin')->id, 'message' => $data['admin_reply'], 'status' => $data['status']]);
            if ($t->user_type === 'restaurant') {
                DB::table('restaurant_notifications')->insert(['restaurant_id' => $t->user_id, 'event_key' => 'support-'.$t->id.'-'.Str::uuid(), 'type' => 'system', 'title' => 'সাপোর্টের উত্তর', 'message' => 'সাপোর্ট অনুরোধ #'.$t->id.'-এর উত্তর এসেছে। সাপোর্ট পেজ দেখুন।', 'created_at' => now(), 'updated_at' => now()]);
            }
        }, 3);

        return back()->with('success', 'উত্তর সংরক্ষণ করা হয়েছে।');
    }
}
