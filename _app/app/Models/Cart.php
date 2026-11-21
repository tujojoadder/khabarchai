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
        $advance = Money::percentage($subtotal, $percent);

        return [
            'unit_price' => $unit,
            'subtotal' => $subtotal,
            'advance_percent' => $percent,
            'advance' => $advance,
            'commission_percent' => $rates['commission_percent'],
            'commission_amount' => Money::percentage($subtotal, $rates['commission_percent']),
            'pay_now' => $advance,
            'due' => (Money::minor($subtotal) - Money::minor($advance)) / 100,
        ];
    }
}
