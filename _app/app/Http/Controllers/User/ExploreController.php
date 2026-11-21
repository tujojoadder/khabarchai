<?php

namespace App\Http\Controllers\User;

use App\DataTables\ExploreFoodListingsDataTable;
use App\DataTables\ExploreRestaurantsDataTable;
use App\Http\Controllers\Controller;
use App\Models\RestaurantType;

class ExploreController extends Controller
{
    public function index(ExploreRestaurantsDataTable $dataTable, ExploreFoodListingsDataTable $foodTable)
    {
        $restaurantTypes = RestaurantType::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        // Normal request -> renders user.explore.index
        // Ajax request   -> shops DataTable returns JSON
        return $dataTable->render('user.explore.index', [
            'restaurantTypes' => $restaurantTypes,
            'foodTable' => $foodTable->html(),
        ]);
    }

    // Ajax endpoint for the explore food cards
    public function foods(ExploreFoodListingsDataTable $foodTable)
    {
        return $foodTable->ajax();
    }
}
