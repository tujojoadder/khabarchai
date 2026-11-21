<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function profile(Request $r)
    {
        return view('admin.profile', ['admin' => $r->user('admin')]);
    }

    public function update(Request $r)
    {
        $admin = $r->user('admin');
        $data = $r->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', Rule::unique('admins')->ignore($admin->id)], 'current_password' => ['required', 'current_password:admin'], 'password' => ['nullable', 'string', 'min:12', 'max:72', new \App\Support\PasswordBytes, 'confirmed']]);
        unset($data['current_password']);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $admin->update($data);
        $r->session()->regenerate();

        return back()->with('success', 'অ্যাডমিন প্রোফাইল আপডেট হয়েছে।');
    }

    public function search(Request $r)
    {
        $data = $r->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($data['q'] ?? '');
        $users = collect();
        $shops = collect();
        $orders = collect();
        if (mb_strlen($q) >= 2) {
            $prefix = addcslashes($q, '_%\\').'%';
            $users = $r->user('admin')->canAccess('customers.view') ? User::where('name', 'like', $prefix)->limit(20)->get(['id', 'name', 'email']) : collect();
            $shops = $r->user('admin')->canAccess('restaurants.view') ? Restaurant::where('name', 'like', $prefix)->limit(20)->get(['id', 'name']) : collect();
            $orders = $r->user('admin')->canAccess('orders.view') ? Order::where('pickup_code', $q)->when(ctype_digit($q), fn ($x) => $x->orWhere('id', (int) $q))->limit(20)->get(['id', 'food_name', 'pickup_code']) : collect();
        }

        return view('admin.search', compact('q', 'users', 'shops', 'orders'));
    }
}
