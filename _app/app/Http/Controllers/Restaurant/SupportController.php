<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\SupportRequest;
use App\Services\SafeImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupportController extends Controller
{
    public const CATEGORIES = [
        'payout' => 'পেআউট / আয়',
        'pickup' => 'পিকআপ কোড / অর্ডার',
        'listing' => 'লিস্টিং',
        'account' => 'অ্যাকাউন্ট / পেআউট অ্যাকাউন্ট',
        'other' => 'অন্য কিছু',
    ];

    public function index(Request $request)
    {
        $shop = Auth::guard('restaurant')->user();

        $filters = \App\Support\SupportFilters::validated($request);
        $base = SupportRequest::query()
            ->where('user_type', 'restaurant')
            ->where('user_id', $shop->id);
        $counts = (clone $base)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $requests = \App\Support\SupportFilters::apply($base->withCount('messages'), $filters)
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('restaurant.support.index', [
            'shop' => $shop,
            'categories' => self::CATEGORIES,
            'requests' => $requests,
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }

    public function store(Request $request)
    {
        $shop = Auth::guard('restaurant')->user();

        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'order_ref' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_urgent' => ['nullable', 'boolean'],
        ], [
            'category.required' => 'সমস্যার ধরন বেছে নিন।',
            'category.in' => 'সঠিক ধরন বেছে নিন।',
            'message.required' => 'সমস্যার বিবরণ লিখুন।',
            'message.min' => 'বিবরণ অন্তত ১০ অক্ষরের হতে হবে।',
            'message.max' => 'বিবরণ ২০০০ অক্ষরের বেশি হতে পারবে না।',
            'image.image' => 'ছবি অবশ্যই একটি ইমেজ ফাইল হতে হবে।',
            'image.mimes' => 'শুধু JPG, PNG বা WEBP ছবি দিন।',
            'image.max' => 'ছবির সাইজ সর্বোচ্চ 5MB হতে পারবে।',
        ]);

        // একসঙ্গে অনেক খোলা অনুরোধ জমা হওয়া ঠেকাতে
        $openCount = SupportRequest::where('user_type', 'restaurant')
            ->where('user_id', $shop->id)
            ->whereIn('status', ['open', 'in_progress'])
            ->count();

        if ($openCount >= 5) {
            return back()->withInput()->withErrors([
                'message' => 'আপনার ৫টি অনুরোধ এখনও খোলা আছে। আগেরগুলোর উত্তর পেলে নতুন পাঠান।',
            ]);
        }

        $orderRef = strip_tags((string) ($data['order_ref'] ?? '')) ?: null;
        $orderId = $orderRef ? $this->matchOrder($shop->id, $orderRef) : null;

        $imagePath = $request->hasFile('image')
            ? app(SafeImageStorage::class)->store($request->file('image'), 'support-private', 'local')
            : null;

        try {
            $ticket = DB::transaction(function () use ($shop, $data, $orderRef, $orderId, $imagePath, $request) {
                Restaurant::whereKey($shop->id)->lockForUpdate()->firstOrFail();
                if (SupportRequest::where('user_type', 'restaurant')->where('user_id', $shop->id)->whereIn('status', ['open', 'in_progress'])->count() >= 5) {
                    throw ValidationException::withMessages(['message' => 'আপনার ৫টি অনুরোধ এখনও খোলা আছে।']);
                }

                return SupportRequest::create([
                    'user_type' => 'restaurant',
                    'user_id' => $shop->id,
                    'category' => $data['category'],
                    'order_ref' => $orderRef,
                    'order_id' => $orderId,
                    'message' => strip_tags($data['message']),
                    'image' => $imagePath,
                    'is_urgent' => $request->boolean('is_urgent'),
                    'status' => 'open',
                ]);
            }, 3);
        } catch (Throwable $e) {
            app(SafeImageStorage::class)->delete($imagePath, 'local');
            throw $e;
        }

        $this->notifyAdmin($ticket, $shop->name);

        $msg = 'আপনার অনুরোধ পাঠানো হয়েছে। সাপোর্ট পেজে উত্তর দেখতে পারবেন।';

        if ($orderRef && ! $orderId) {
            $msg .= ' (দেওয়া কোডটি আপনার কোনো অর্ডারের সঙ্গে মেলেনি, আমরা নিজেরা যাচাই করে নেব।)';
        }

        return redirect()
            ->route('restaurant.support.index')
            ->with('success', $msg);
    }

    public function show(Request $request, SupportRequest $ticket)
    {
        abort_unless($ticket->user_type === 'restaurant' && (int) $ticket->user_id === (int) $request->user('restaurant')->id, 404);

        return view('shared.support-thread', ['ticket' => $ticket, 'messages' => $ticket->messages()->paginate(30), 'role' => 'restaurant', 'shop' => $request->user('restaurant')]);
    }

    public function reply(Request $request, SupportRequest $ticket)
    {
        $shop = $request->user('restaurant');
        abort_unless($ticket->user_type === 'restaurant' && (int) $ticket->user_id === (int) $shop->id, 404);
        $data = $request->validate(['message' => ['required', 'string', 'min:2', 'max:2000']]);
        DB::transaction(function () use ($shop, $ticket, $data) {
            Restaurant::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $t = SupportRequest::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($t->status === 'resolved' && SupportRequest::where('user_type', 'restaurant')->where('user_id', $shop->id)->whereIn('status', ['open', 'in_progress'])->count() >= 5) {
                throw ValidationException::withMessages(['message' => 'আপনার ৫টি অনুরোধ এখনও খোলা আছে।']);
            }
            $t->messages()->create(['sender_type' => 'restaurant', 'sender_id' => $shop->id, 'message' => $data['message'], 'status' => 'open']);
            $t->forceFill(['status' => 'open'])->save();
        }, 3);

        return back()->with('success', 'আপনার উত্তর সংরক্ষিত হয়েছে।');
    }

    /** Match a new KC code, legacy UC/UB codes, or an explicit order ID. */
    private function matchOrder(int $restaurantId, string $ref): ?int
    {
        $base = fn () => Order::where('restaurant_id', $restaurantId);
        if (preg_match('/^#([0-9]+)$/', trim($ref), $id)) {
            return $base()->whereKey((int) $id[1])->value('id');
        }
        $typed = $this->normalize($ref);
        if ($typed === '') return null;
        $codes = strlen($typed) > 4 && preg_match('/^(KC|UC|UB)(.+)$/', $typed, $parts)
            ? [$parts[1].'-'.$parts[2]]
            : [$typed, 'KC-'.$typed, 'UC-'.$typed, 'UB-'.$typed];
        $matches = $base()->whereIn('pickup_code', $codes)->orderByDesc('id')->limit(2)->pluck('id');
        if ($matches->count() === 1) return (int) $matches->first();
        // Ambiguous bare codes need their prefix; never link to an unrelated order ID.
        if ($matches->count() > 1) return null;
        return ctype_digit($typed) ? $base()->whereKey((int) $typed)->value('id') : null;
    }

    private function normalize(string $value): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $value));
    }

    /** নতুন অনুরোধ এলে অ্যাডমিনের ইমেইলে জানায় (SUPPORT_EMAIL সেট না থাকলে কিছু করে না) */
    private function notifyAdmin(SupportRequest $t, string $shopName): void
    {
        $to = config('services.support_email');

        if (! $to) {
            return;
        }

        $subject = ($t->is_urgent ? '[জরুরি] ' : '').'নতুন সাপোর্ট অনুরোধ #'.$t->id.' — '.$shopName;

        $body = "দোকান: {$shopName} (ID {$t->user_id})\n"
            .'ধরন: '.(self::CATEGORIES[$t->category] ?? $t->category)."\n"
            .'অর্ডার/কোড: '.($t->order_ref ?: '—').($t->order_id ? " (অর্ডার ID {$t->order_id})" : '')."\n\n"
            .$t->message
            .($t->image ? "\n\nস্ক্রিনশট: ".route('support.image', $t) : '');

        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
        } catch (Throwable $e) {
            Log::warning('Support email failed', ['ticket' => $t->id, 'error' => $e->getMessage()]);
        }
    }
}
