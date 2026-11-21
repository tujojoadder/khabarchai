<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Restaurant extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        // Basic Information
        'name',
        'user_name',
        'owner_name',
        'email',
        'phone',
        'password',

        // Images
        'logo_url',
        'cover_url',

        // Location
        'address',
        'division_id',
        'district_id',
        'upazila_id',
        'latitude',
        'longitude',

        // Restaurant Status
        'status',

        'is_blocked',

        // Payout Information
        'payout_method_id',
        'payout_account_number',
        'payout_account_holder_name',

        'restaurant_type_id',

        // Bank Information
        'payout_bank_name',
        'payout_branch_name',
        'payout_routing_number',

        // Restaurant Details
        'description',
        'opening_time',
        'closing_time',

        // Rating
        'rating',
        'rating_count',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'notification_preferences' => 'array',
        'password' => 'hashed',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'rating' => 'decimal:2',
        'is_blocked' => 'boolean',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(RestaurantType::class, 'restaurant_type_id');
    }

    // Ei restaurant-ke jara follow kore (pivot: restaurant_followers)
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'restaurant_followers')->withTimestamps();
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    // $restaurant->opening_hours  =>  "সকাল 8টা – রাত 9টা"  (সময় না থাকলে null)
    protected function openingHours(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->opening_time || ! $this->closing_time) {
                return null;
            }

            return static::bnTime($this->opening_time).' – '.static::bnTime($this->closing_time);
        });
    }

    // "20:30:00" => "রাত 8:30",  "09:00:00" => "সকাল 9টা"
    public static function bnTime(string $time): string
    {
        $t = Carbon::parse($time);
        $h = (int) $t->format('G');

        $period = match (true) {
            $h >= 4 && $h < 6 => 'ভোর',
            $h >= 6 && $h < 12 => 'সকাল',
            $h >= 12 && $h < 16 => 'দুপুর',
            $h >= 16 && $h < 17 => 'বিকাল',
            $h >= 17 && $h < 20 => 'সন্ধ্যা',
            default => 'রাত',
        };

        $h12 = $h % 12 ?: 12;
        $m = (int) $t->format('i');

        return $period.' '.$h12.($m ? ':'.$t->format('i') : 'টা');
    }
}
