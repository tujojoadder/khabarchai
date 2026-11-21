<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $table = 'districts';

    protected $fillable = [
        'division_id',
        'name_en',
        'bn_name',
        'status',
        'lat',
        'lon',
        'url',
    ];

    public function division()
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function upazilas()
    {
        return $this->hasMany(Upazila::class, 'district_id');
    }
}
