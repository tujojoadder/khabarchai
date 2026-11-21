<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportRequest extends Model
{
    protected $fillable = [
        'user_type',
        'user_id',
        'category',
        'order_ref',
        'order_id',
        'message',
        'image',
        'is_urgent',
        'status',        // open | in_progress | resolved
        'admin_reply',
        'replied_at',
    ];

    protected $casts = [
        'is_urgent' => 'boolean',
        'replied_at' => 'datetime',
    ];

    public const STATUS_LABELS = [
        'open' => 'অপেক্ষমাণ',
        'in_progress' => 'দেখা হচ্ছে',
        'resolved' => 'সমাধান হয়েছে',
    ];

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function messages()
    {
        return $this->hasMany(SupportMessage::class)->orderByDesc('id');
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class, 'user_id')->withTrashed();
    }
}
