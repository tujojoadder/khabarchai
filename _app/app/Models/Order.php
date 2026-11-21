<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const PICKUP_GRACE_MINUTES = 15;
    protected $fillable = [
        'savings_snapshot_known',
        'original_unit_price',
        'savings_amount',
        'commission_percent',
        'commission_amount',
        'restaurant_payout_id',
        'is_refund_payed',
        'customer_phone',
        'pickup_code',          // পিকআপের কোড (রেস্টুরেন্ট এটা verify করে খাবার দেয়)
        'user_id',              // কাস্টমার (users.id)
        'restaurant_id',        // রেস্টুরেন্ট (restaurants.id)
        'food_listing_id',      // খাবারের লিস্টিং (food_listings.id)
        'food_name',            // অর্ডারের সময়কার খাবারের নাম (snapshot)
        'food_image',           // অর্ডারের সময়কার ছবি (snapshot)
        'quantity',             // কতগুলো কিনেছে
        'unit_price',           // প্রতিটির দাম (অর্ডারের সময়কার)
        'subtotal',             // মোট দাম = unit_price × quantity
        'advance_percent',      // অগ্রিমের শতাংশ (অর্ডারের সময়কার)
        'advance_amount',       // এখন অনলাইনে দেওয়ার অগ্রিম টাকা
        'due_amount',           // বাকি টাকা, পিকআপে দোকানে দেবে
        'payment_status',       // টাকার অবস্থা:
        //   unpaid     = default, payment শুরু হয়নি
        //   pending    = gateway পেজে আছে, ২০ মিনিটের মধ্যে payment হতে হবে
        //   paid       = অগ্রিম সফলভাবে দেওয়া হয়েছে
        //   failed     = gateway fail করেছে (বা শুরুই করা যায়নি)
        //   cancelled  = কাস্টমার gateway থেকে cancel করেছে
        //   expired    = ২০ মিনিটে payment হয়নি, cron release করেছে
        //   refund_due = টাকা কেটেছে কিন্তু অর্ডার দেওয়া যায়নি (sold out বা pickup সময় পার), admin-কে refund দিতে হবে
        'payment_method',       // কোন মাধ্যমে দিয়েছে (SSLCommerz card_type, যেমন bKash/Nagad/card)
        'transaction_id',       // SSLCommerz-এ পাঠানো unique tran_id
        'paid_at',              // payment সফল (বা refund_due) হওয়ার সময়
        'status',               // অর্ডারের অবস্থা:
        //   confirmed = পিকআপের অপেক্ষা (জন্ম থেকেই এটা থাকে, তাই payment_status আগে দেখো)
        //   collected = কাস্টমার খাবার নিয়ে গেছে
        //   no_show   = paid কিন্তু পিকআপের সময় + ১৫ মিনিট পার, কেউ নেয়নি
        //   cancelled = অর্ডার হয়নি বা বাতিল (failed/cancelled/expired/refund_due)
        'pickup_date',          // পিকআপের তারিখ (অর্ডারের সময়কার snapshot)
        'pickup_start_time',    // পিকআপ শুরুর সময় (snapshot)
        'pickup_end_time',      // পিকআপ শেষের সময় (snapshot)
        'collected_at',         // খাবার নেওয়ার সময় (status = collected হলে)
        'refunded_at',          // admin refund dilo kobe (shudhu refund_due order-er jonno)
        'refund_reference',     // refund-er ref / transaction id
        'refunded_by',          // je admin refund mark korlo
    ];

    protected $casts = [
        'commission_percent' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'is_refund_payed' => 'boolean',
        'pickup_date' => 'date',
        'collected_at' => 'datetime',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Restaurant soft-delete hole-o purano order-e naam dekhano jabe
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }

    public function foodListing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class)->withTrashed();
    }

    // SSLCommerz record of the successful payment (all_transactions)
    public function transaction(): HasOne
    {
        return $this->hasOne(AllTransaction::class);
    }

    /** Taka kete gechhilo kintu order hoyni, ar admin refund diye diyechhe */
    public function isRefunded(): bool
    {
        return $this->payment_status === 'refund_due' && $this->refunded_at !== null;
    }

    /** Advance payment has been validated by SSLCommerz */
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function payableAmount(): float
    {
        return round((float) $this->advance_amount, 2);
    }

    public function pickupEndsAt(): Carbon
    {
        return Carbon::parse($this->pickup_date->format('Y-m-d') . ' ' . $this->pickup_end_time);
    }

    public function pickupStartsAt(): Carbon
    {
        return Carbon::parse($this->pickup_date->format('Y-m-d').' '.$this->pickup_start_time);
    }

    /** upcoming | done | expired */
    public function displayStatus(): string
    {
        return match (true) {
            $this->status === 'collected' => 'done',
            $this->status === 'no_show' || now()->greaterThanOrEqualTo($this->pickupEndsAt()->addMinutes(self::PICKUP_GRACE_MINUTES)) => 'expired',
            default => 'upcoming',
        };
    }

    public function pickupWindowLabel(): string
    {
        return FoodListing::formatPickupWindow(
            $this->pickup_date,
            $this->pickup_start_time,
            $this->pickup_end_time
        );
    }

    public function imageSrc(): string
    {
        return FoodListing::resolveImageUrl($this->food_image);
    }

    // Advance ekhono paid na hole pickup-e puro subtotal-i dite hobe
    public function amountDueAtPickup(): float
    {
        return (float) ($this->payment_status === 'paid' ? $this->due_amount : $this->subtotal);
    }

    public static function generatePickupCode(?int $restaurantId = null): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = 'KC-';

            for ($i = 0; $i < 4; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }

            // ওই রেস্টুরেন্টে এই কোড আগে থেকে থাকলে আবার বানাবে
            $exists = $restaurantId
                ? static::where('restaurant_id', $restaurantId)->where('pickup_code', $code)->exists()
                : false;
        } while ($exists);

        return $code;
    }
}
