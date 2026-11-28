<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['advance_percent' => '20', 'commission_percent' => '10', 'gateway_charge_percent' => '0', 'minimum_payout_amount' => '100', 'minimum_online_payment' => '20'] as $key => $value) {
            SiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('site_settings.all');
    }
}
