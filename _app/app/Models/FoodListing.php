<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FoodListing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'restaurant_id',
        'image_url',
        'name',
        'description',
        'food_category_id',
        'quantity',
        'remaining_quantity',
        'confirmed_order',
        'item_quantity',
        'item_unit_id',
        'original_price',
        'discounted_price',
        'discount_percent',
        'pickup_date',
        'pickup_start_time',
        'pickup_end_time',
        'pickup_address',
        'is_draft',
        'status', // active,sold_out,expired
    ];

    protected $casts = [
        'pickup_date' => 'date',
        'is_draft' => 'boolean',
        'original_price' => 'decimal:2',
        'discounted_price' => 'decimal:2',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function itemUnit(): BelongsTo
    {
        return $this->belongsTo(ItemUnit::class);
    }

    public function foodCategory(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Stock ache + pickup window shesh hoy nai + draft na */
    public function isAvailable(): bool
    {
        if ($this->is_draft || $this->remaining_quantity < 1) {
            return false;
        }

        $end = Carbon::parse($this->pickup_date->format('Y-m-d').' '.$this->pickup_end_time);

        return $end->isFuture();
    }

    /** remaining_quantity অনুযায়ী active <-> sold_out বদলায় (draft/expired ছোঁয় না) */
    public function syncStockStatus(): void
    {
        if ($this->remaining_quantity <= 0 && $this->status === 'active') {
            $this->update(['status' => 'sold_out']);
        } elseif ($this->remaining_quantity > 0 && $this->status === 'sold_out' && $this->isAvailable()) {
            $this->update(['status' => 'active']);
        }
    }

    // $food->image_src
    protected function imageSrc(): Attribute
    {
        return Attribute::get(fn () => static::resolveImageUrl($this->image_url));
    }

    public function pickupWindowLabel(): string
    {
        return static::formatPickupWindow($this->pickup_date, $this->pickup_start_time, $this->pickup_end_time);
    }

    /**
     * ASSUMPTION: image_url full URL hole seta-i, na hole storage disk-er path dhora hoyeche.
     * Tomar upload logic onujayi ei ek jaygay bodle nao.
     */
    public static function resolveImageUrl(?string $path): string
    {
        if (! $path) {
            return asset('assets/images/food-default-hd-v4.png');
        }

        return Str::startsWith($path, ['http://', 'https://', '/'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }

    public static function UserResolveImageUrl(?string $path): string
    {
        if (! $path) {
            return asset('assets/images/avater.png');
        }

        return Str::startsWith($path, ['http://', 'https://', '/'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }

    public static function resolveResturantImageUrl(?string $path): string
    {
        if (! $path) {
            return asset('assets/images/restaurant-icon-v2.png');
        }

        return Str::startsWith($path, ['http://', 'https://', '/'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }

    public static function resolveResturantCoverImageUrl(?string $path): string
    {
        if (! $path) {
            return asset('assets/images/cover.png');
        }

        return Str::startsWith($path, ['http://', 'https://', '/'])
            ? $path
            : asset('storage/'.ltrim($path, '/'));
    }

    // "আজ, 7:00 PM – 9:00 PM"
    public static function formatPickupWindow($date, string $start, string $end): string
    {
        $date = Carbon::parse($date);
        $day = $date->isToday() ? 'আজ' : ($date->isTomorrow() ? 'আগামীকাল' : $date->format('d M Y'));

        return $day.', '.Carbon::parse($start)->format('g:i A').' – '.Carbon::parse($end)->format('g:i A');
    }
}



