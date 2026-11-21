<?php

namespace App\Http\Controllers;

use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SupportImageController extends Controller
{
    public function show(Request $r, SupportRequest $ticket)
    {
        abort_unless((Auth::guard('admin')->check() && Auth::guard('admin')->user()->canAccess('support.view')) || ($ticket->user_type === 'restaurant' && Auth::guard('restaurant')->check() && ! Auth::guard('restaurant')->user()->is_blocked && (int) Auth::guard('restaurant')->id() === (int) $ticket->user_id), 403);
        abort_unless($ticket->image && ! str_contains($ticket->image, '..'), 404);
        $disk = str_starts_with($ticket->image, 'support-private/') ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($ticket->image), 404);

        return Storage::disk($disk)->response($ticket->image, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private,no-store']);
    }
}
