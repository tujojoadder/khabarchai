<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $user = $request->user('web');
        $shop = $this->shop($slug);

        abort_unless(
            $user->hasOrderedFrom($shop->id),
            403,
            'এই দোকান থেকে অর্ডার করলেই রিভিউ দিতে পারবেন।'
        );

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], [
            'rating.required' => 'অনুগ্রহ করে স্টার দিয়ে রেটিং দিন।',
            'rating.between' => 'রেটিং ১ থেকে ৫ এর মধ্যে হতে হবে।',
            'comment.max' => 'মন্তব্য সর্বোচ্চ ৫০০ অক্ষরের হতে পারবে।',
        ]);

        DB::transaction(function () use ($user, $shop, $data) {
            Restaurant::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            Rating::updateOrCreate(
                ['user_id' => $user->id, 'restaurant_id' => $shop->id],
                [
                    'rating' => $data['rating'],
                    'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
                ]
            );

        });

        return redirect()
            ->to(route('user.shop.show', $slug).'#reviews')
            ->with('rating_status', 'আপনার রিভিউ সংরক্ষণ করা হয়েছে। ধন্যবাদ!');
    }

    public function destroy(Request $request, string $slug)
    {
        $user = $request->user('web');
        $shop = $this->shop($slug);

        DB::transaction(function () use ($user, $shop) {
            Restaurant::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            Rating::where('user_id', $user->id)
                ->where('restaurant_id', $shop->id)
                ->delete();

        });

        return redirect()
            ->to(route('user.shop.show', $slug).'#reviews')
            ->with('rating_status', 'আপনার রিভিউ মুছে ফেলা হয়েছে।');
    }

    private function shop(string $slug): Restaurant
    {
        return Restaurant::where('user_name', $slug)
            ->where('status', 'approved')
            ->where('is_blocked', false)
            ->firstOrFail();
    }
}
