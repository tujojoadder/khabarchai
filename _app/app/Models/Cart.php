<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = ['user_id', 'food_listing_id', 'quantity'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function foodListing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class);
    }

    /**
     * Ekhono kena jabe kina: shop approved, listing available, stock-e quantity ache.
     * (foodListing.restaurant eager-load thakle extra query lagbe na)
     */
    public function isPurchasable(): bool
    {
        $food = $this->foodListing;
        $shop = $food?->restaurant;

        return $food
            && $shop
            && $shop->status === 'approved'
            && ! $shop->is_blocked
            && $food->isAvailable()
            && $this->quantity <= $food->remaining_quantity;
    }

    /**
     * Item-wise hisab. Advance = subtotal-er advance_percent%,
     * Gateway costs are paid from the company commission; checkout has no surcharge.
     */
    public function pricing(): array
    {
        $unit = (float) $this->foodListing->discounted_price;
        $subtotal = (Money::minor($this->foodListing->discounted_price) * (int) $this->quantity) / 100;
        $rates = SiteSetting::checkoutRates();
        $percent = $rates['advance_percent'];
        $percentAdvance = Money::percentage($subtotal, $percent);

        // Admin setting 'minimum_online_payment' is BOTH the minimum online payment and the minimum
        // order amount: an order whose subtotal is below it cannot be placed ('below_minimum').
        $subtotalMinor = Money::minor($subtotal);
        $percentMinor = Money::minor($percentAdvance);

        // Online payment is always a WHOLE taka: the percentage advance is rounded UP
        // (21.10 -> 22, 21.50 -> 22), then the admin minimum is applied, and it never exceeds the subtotal.
        // advance / due / commission are stored as AMOUNTS on the order, so payouts, refunds,
        // no-show and reports all keep working. With a whole-taka price the shop-side due is whole too.
        $wholePercentMinor = (int) (ceil($percentMinor / 100) * 100);
        $minimumOnline = SiteSetting::minimumOnlinePayment();
        $advanceMinor = min($subtotalMinor, max($wholePercentMinor, Money::minor($minimumOnline)));
        $raised = $advanceMinor > $wholePercentMinor; // the minimum pushed it above the rounded percentage
        $dueMinor = $subtotalMinor - $advanceMinor;

        // orders.advance_percent is an integer snapshot used for display ("X% advance") only.
        $effectivePercent = $percent;
        if ($advanceMinor !== $wholePercentMinor && $subtotalMinor > 0) {
            $effectivePercent = $dueMinor > 0
                ? max(1, min(99, (int) round($advanceMinor * 100 / $subtotalMinor)))
                : 100;
        }

        return [
            'unit_price' => $unit,
            'subtotal' => $subtotal,
            'advance_percent' => $effectivePercent,
            'configured_advance_percent' => $percent,
            'advance_raised' => $raised,
            'minimum_online' => $minimumOnline,
            'below_minimum' => $subtotalMinor < Money::minor($minimumOnline),
            'advance' => $advanceMinor / 100,
            'commission_percent' => $rates['commission_percent'],
            'commission_amount' => Money::percentage($subtotal, $rates['commission_percent']),
            'pay_now' => $advanceMinor / 100,
            'due' => $dueMinor / 100,
        ];
    }
}
