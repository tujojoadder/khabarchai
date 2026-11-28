<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'advance_percent' => ['required', 'integer', 'min:10', 'max:100'],
            'commission_percent' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100', 'lte:advance_percent'],
            'minimum_payout_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            // SSLCommerz rejects anything below 10 BDT, so the floor is 10
            'minimum_online_payment' => ['required', 'numeric', 'decimal:0,2', 'min:10', 'max:500000'],
        ]);
        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }
        });
        Cache::forget('site_settings.all');

        return back()->with('success', 'সেটিংস সংরক্ষিত হয়েছে।');
    }
}
