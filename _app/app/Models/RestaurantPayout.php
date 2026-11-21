<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantPayout extends Model
{
    protected $fillable = [
        'restaurant_id',
        'week_start',
        'week_end',
        'orders_count',
        'sales',
        'advance_total',
        'cash_total',
        'commission_percent',
        'commission_amount',
        'amount',                 // ei soptaher net
        'carried_in',             // ager soptah theke asha
        'total_amount',           // amount + carried_in (asol pathano taka)
        'minimum_amount',         // freeze-er shomoyer minimum
        'status',                 // pending | paid | carried
        'carried_to_payout_id',
        'payout_method',          // snapshot, jemon "bKash •••8821"
        'payout_method_id',
        'payout_account_number',
        'payout_account_holder_name',
        'payout_bank_name',
        'payout_branch_name',
        'payout_routing_number',
        'reference',              // taka pathanor transaction id
        'paid_at',
        'paid_by',
        'note',
    ];

    protected $casts = [
        'week_start' => 'date',
        'week_end' => 'date',
        'paid_at' => 'datetime',
        'sales' => 'decimal:2',
        'advance_total' => 'decimal:2',
        'cash_total' => 'decimal:2',
        'commission_percent' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'amount' => 'decimal:2',
        'carried_in' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'paid_by');
    }

    /** Ei record-e je ager soptahgulo jog hoyechhe */
    public function carriedFrom(): HasMany
    {
        return $this->hasMany(self::class, 'carried_to_payout_id');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Minimum-er niche chhilo, porer soptahe jhule gechhe */
    public function isCarried(): bool
    {
        return $this->status === 'carried';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
