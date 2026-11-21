<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user('web');

        $ordersCount = (int) $user->total_orders;
        $followingCount = (int) $user->following_count;
        $savings = (float) $user->savings_total;

        return view('user.profile.index', compact('user', 'ordersCount', 'followingCount', 'savings'));
    }

    public function update(Request $r)
    {
        $user = $r->user('web');
        $data = $r->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/D'],
            'current_password' => ['required', 'current_password:web'], 'password' => ['nullable', 'string', 'min:12', 'max:72', new \App\Support\PasswordBytes, 'confirmed']]);
        unset($data['current_password']);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $user->update($data);
        $r->session()->regenerate();

        return back()->with('success', 'প্রোফাইল সংরক্ষিত হয়েছে।');
    }
}
