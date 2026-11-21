<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // is_blocked ei list-e nai: shudhu admin controller-e alada kore set hoy
    protected $fillable = [
        'name',
        'user_name',
        'email',
        'phone',
        'password',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_blocked' => 'boolean',
    ];

    public function locations()
    {
        return $this->hasMany(UserLocation::class);
    }

    public function cartItems()
    {
        return $this->hasMany(Cart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function followedRestaurants()
    {
        return $this->belongsToMany(Restaurant::class, 'restaurant_followers')->withTimestamps();
    }

    public function restaurantRatings()
    {
        return $this->hasMany(Rating::class);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * Admin customer list/details: orders_count + total_spent (subquery, N+1 nai).
     *  - orders_count : paid order-er songkha
     *  - total_spent  : collected -> subtotal (advance + dokane nogod),
     *                   confirmed / no_show -> shudhu advance (PayoutService-er moto hishab)
     */
    public function scopeWithCustomerStats(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('users.*');
        }

        return $query->addSelect(['users.orders_count', 'users.total_spent']);
    }

    /**
     * Ei user ki ei restaurant theke order korechhe? (review dewar yogyota)
     */
    public function hasOrderedFrom(int $restaurantId): bool
    {
        return $this->orders()
            ->where('restaurant_id', $restaurantId)
            ->where('payment_status', 'paid')   // pending / failed payment-er order-e review dewa jabe na
            // ->where('status', 'completed')   // chaile shudhu pickup hoye jaoya order e allow koro
            ->exists();
    }
}
