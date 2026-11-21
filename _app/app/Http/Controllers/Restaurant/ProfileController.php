<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\UpdateRestaurantPayoutRequest;
use App\Http\Requests\Restaurant\UpdateRestaurantProfileRequest;
use App\Models\RestaurantPayoutMethod;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    public function updatePassword(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:restaurant'],
            'password' => ['required', 'string', 'min:12', 'max:72', new \App\Support\PasswordBytes, 'confirmed', 'different:current_password'],
        ]);
        $request->user('restaurant')->forceFill([
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();
        $request->session()->regenerate();

        return back()->with('status', 'পাসওয়ার্ড পরিবর্তন হয়েছে।');
    }

    public function index()
    {
        $shop = auth('restaurant')->user();

        $payoutMethods = RestaurantPayoutMethod::where('is_active', true)
            ->get(['id', 'name', 'is_bank']);

        return view('restaurant.profile.index', compact('shop', 'payoutMethods'));
    }

    // ব্যবসার তথ্য (ছবি আলাদা AJAX route-এ যায়)
    public function update(UpdateRestaurantProfileRequest $request)
    {
        $request->user('restaurant')->update($request->validated());

        return back()->with('status', 'প্রোফাইল আপডেট হয়েছে।');
    }

    // পেআউট অ্যাকাউন্ট
    public function updatePayout(UpdateRestaurantPayoutRequest $request)
    {
        $shop = $request->user('restaurant');

        $data = $request->validated();
        unset($data['current_password']); // শুধু verify-এর জন্য, DB-তে যাবে না

        // wallet (bKash/Nagad) হলে আগের bank তথ্য মুছে দিই
        if (! $request->isBankMethodSelected()) {
            $data['payout_bank_name'] = null;
            $data['payout_branch_name'] = null;
            $data['payout_routing_number'] = null;
        }

        $oldMethodId = $shop->payout_method_id;

        $shop->update($data);

        // audit log: কে, কখন, কোন IP থেকে payout বদলালো
        Log::info('Restaurant payout updated', [
            'restaurant_id' => $shop->id,
            'old_method_id' => $oldMethodId,
            'new_method_id' => $shop->payout_method_id,
            'ip' => $request->ip(),
        ]);

        return back()->with('status', 'পেআউট অ্যাকাউন্ট আপডেট হয়েছে।');
    }
}
