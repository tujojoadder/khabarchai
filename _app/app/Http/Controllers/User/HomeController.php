<?php

namespace App\Http\Controllers\User;

use App\DataTables\UserFoodListingsDataTable;
use App\DataTables\UserRestaurantsDataTable;
use App\Http\Controllers\Controller;
use App\Models\RestaurantType;

class HomeController extends Controller
{
    public function index(UserRestaurantsDataTable $dataTable, UserFoodListingsDataTable $foodTable)
    {
        // Filter chips come from the restaurant_types table
        $restaurantTypes = RestaurantType::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        // Normal request -> renders user.home.index
        // Ajax request   -> shops DataTable returns JSON
        return $dataTable->render('user.home.index', [
            'restaurantTypes' => $restaurantTypes,
            'foodTable' => $foodTable->html(),
        ]);
    }

    // Ajax endpoint for the "এখন সংগ্রহ করুন" food cards
    public function foods(UserFoodListingsDataTable $foodTable)
    {
        return $foodTable->ajax();
    }
}
