<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Upazila;

class LocationController extends Controller
{
    public function districts(string $divisionId)
    {
        return District::where('division_id', $divisionId)
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'bn_name']);
    }

    public function upazilas(string $districtId)
    {
        return Upazila::where('district_id', $districtId)
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'bn_name']);
    }
}
