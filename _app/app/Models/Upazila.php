<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Upazila extends Model
{
    protected $table = 'upazilas';

    protected $fillable = [
        'district_id',
        'name_en',
        'bn_name',
        'status',
        'url',
    ];

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }
}
