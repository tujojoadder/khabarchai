<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use App\Services\OrderPaymentService;
use Illuminate\Validation\ValidationException;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'site_settings.all';

    /**
     * SiteSetting::get('advance_percent', 20)
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember(self::CACHE_KEY, 60, fn() => static::pluck('value', 'key')->all());

        return $all[$key] ?? $default;
    }

    /** Read both order rates from one settings snapshot. */
    public static function checkoutRates(): array
    {
        // One authoritative SQL snapshot: admin changes apply immediately to new orders.
        $all = static::pluck('value', 'key')->all();
        $advance = (string) ($all['advance_percent'] ?? 20);
        $commission = (string) ($all['commission_percent'] ?? 10);
        if (
            ! preg_match('/^\d+$/D', $advance) || (int) $advance < 10 || (int) $advance > 100
            || ! preg_match('/^\d+(?:\.\d{1,2})?$/D', $commission)
            || (float) $commission > (int) $advance
        ) {
            throw ValidationException::withMessages(['cart' => 'পেমেন্টের হার সঠিক নেই। অ্যাডমিনকে অগ্রিম ও কমিশন সেটিংস যাচাই করতে বলুন।']);
        }

        return ['advance_percent' => (int) $advance, 'commission_percent' => (float) $commission];
    }

    /**
     * SiteSetting::set('advance_percent', 25)
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** Rate for NEW orders only. Existing orders keep their snapshot. */
    public static function commissionPercent(): float
    {
        $value = static::get('commission_percent', 10);
        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
            throw ValidationException::withMessages([
                'commission_percent' => 'কমিশন সেটিংস সঠিক নয়। Admin Settings থেকে ০–১০০ শতাংশ দিন।',
            ]);
        }

        return round((float) $value, 2);
    }

    /** Advance payment percent (default 20) */
    public static function advancePercent(): int
    {
        return max(10, min(100, (int) static::get('advance_percent', 20)));
    }

    /**
     * Minimum amount a customer must pay online at checkout (admin setting 'minimum_online_payment').
     * Default 20, always a whole taka (rounded up); never below the gateway's floor (SSLCommerz rejects < 10 BDT).
     */
    public static function minimumOnlinePayment(): float
    {
        $value = static::get('minimum_online_payment', 20);
        $value = is_numeric($value) ? (float) $value : 20.0;

        return (float) ceil(max(OrderPaymentService::MIN_GATEWAY_AMOUNT, $value));
    }

    /** Customer gateway surcharge is always zero; the platform bears the actual fee. */
    public static function gatewayChargePercent(): float
    {
        return 0.0; // Merchant bears gateway costs; never surcharge checkout.
    }
}
