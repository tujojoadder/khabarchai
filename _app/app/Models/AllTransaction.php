<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllTransaction extends Model
{
    protected $table = 'all_transactions';

    protected $fillable = [
        'order_id',
        'user_id',
        'restaurant_id',
        'tran_id',
        'val_id',
        'bank_tran_id',
        'status',
        'amount',
        'store_amount',
        'currency',
        'card_type',
        'card_no',
        'card_brand',
        'card_issuer',
        'card_issuer_country',
        'risk_level',
        'risk_title',
        'tran_date',
        'source',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'store_amount' => 'decimal:2',
        'tran_date' => 'datetime',
        'gateway_response' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }
}
