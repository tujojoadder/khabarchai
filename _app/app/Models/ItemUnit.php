<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemUnit extends Model
{
    use HasFactory;

    protected $table = 'item_units';

    protected $fillable = [
        'name',
        'slug',
    ];

    public function foodListings(): HasMany
    {
        return $this->hasMany(FoodListing::class);
    }
}
