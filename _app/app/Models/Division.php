<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Division extends Model
{
    protected $table = 'divisions';

    protected $fillable = [
        'name_en',
        'bn_name',
        'status',
        'url',
    ];

    public function districts()
    {
        return $this->hasMany(District::class, 'division_id');
    }
}
