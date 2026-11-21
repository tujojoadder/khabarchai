<?php

namespace App\DataTables;

use App\Models\FoodListing;
use App\Support\Nearby;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class UserFoodListingsDataTable extends DataTable
{
    public const RADIUS_KM = 5;                // default radius (km)

    public const RADIUS_OPTIONS = [5, 7, 10];    // radius filter-e jeta jeta select kora jabe

    public const PAGE_SIZE = 12;

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            // Each row = one existing "food-card" (same markup as the old static card)
            ->addColumn('card', fn (FoodListing $f) => view('user.home.partials.food-card', ['f' => $f])->render())
            ->rawColumns(['card'])
            ->setRowId('id');
    }

    public function query(FoodListing $model): QueryBuilder
    {
        $loc = auth('web')->user()->locations()->where('is_default', true)->first();

        $query = $model->newQuery()
            ->select('food_listings.*')
            ->selectRaw(
                '(6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(restaurants.latitude)) * cos(radians(restaurants.longitude) - radians(?)) + sin(radians(?)) * sin(radians(restaurants.latitude))))) AS distance_km',
                [$loc->latitude, $loc->longitude, $loc->latitude]
            )
            ->join('restaurants', 'restaurants.id', '=', 'food_listings.restaurant_id')
            ->whereNull('restaurants.deleted_at')
            ->where('restaurants.status', 'approved')
            ->where('restaurants.is_blocked', false)
            ->where(function ($q) use ($loc) {
                Nearby::bound($q, (float) $loc->latitude, (float) $loc->longitude, $this->radius());
            })
            ->with(['restaurant:id,name,user_name', 'itemUnit:id,name'])

            ->where('food_listings.is_draft', false)
            ->where('food_listings.remaining_quantity', '>', 0)
            // TODO: add your "active" value if food_listings.status has one, e.g.
            // ->where('food_listings.status', 'active')

            // pickup window has not ended yet
            ->where(function ($q) {
                $q->where('food_listings.pickup_date', '>', today()->toDateString())
                    ->orWhere(function ($q) {
                        $q->where('food_listings.pickup_date', today()->toDateString())
                            ->where('food_listings.pickup_end_time', '>=', now()->format('H:i:s'));
                    });
            })

            // same restaurant-type chip filter as the shops list
            ->when(request()->input('type_id'), fn ($q, $id) => $q->where('restaurants.restaurant_type_id', $id))
            ->when(request()->input('q'), function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('food_listings.name', 'like', "%{$s}%")
                        ->orWhere('restaurants.name', 'like', "%{$s}%");
                });
            })

            ->having('distance_km', '<=', $this->radius());

        // sort dropdown: near (default) | soon | discount | price
        switch (request()->input('sort')) {
            case 'soon': // shigghiri shesh hobe
                $query->orderBy('food_listings.pickup_date')
                    ->orderBy('food_listings.pickup_end_time');
                break;
            case 'discount': // besi chhar age
                $query->orderByRaw('(CASE WHEN food_listings.original_price > 0 THEN (food_listings.original_price - food_listings.discounted_price) / food_listings.original_price ELSE 0 END) DESC');
                break;
            case 'price': // kom dam age
                $query->orderBy('food_listings.discounted_price');
                break;
        }

        return $query
            ->orderBy('distance_km')
            ->orderBy('food_listings.pickup_date')
            ->orderBy('food_listings.pickup_start_time');
    }

    // ?radius= (5/7/10) — onno kichu ele default 10
    protected function radius(): int
    {
        $r = (int) request()->input('radius');

        return in_array($r, self::RADIUS_OPTIONS, true) ? $r : self::RADIUS_KM;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('foodsTable')
            ->columns([
                Column::make('card')->title('')->orderable(false)->searchable(false),
            ])
            ->ajax([
                'url' => route('user.home.foods'),
                'data' => 'function (d) { d.type_id = $("#category-chips .chip.active").data("type-id") || ""; d.q = $("#searchInput").val() || ""; d.radius = $("#radiusFilter").val() || ""; d.sort = $("#sortFilter").val() || ""; }',
            ])
            ->ordering(false)
            ->pageLength(self::PAGE_SIZE)
            ->dom('rt')
            ->parameters([
                'drawCallback' => 'function () { window.renderFoodCards(this.api()); }',
            ]);
    }

    protected function filename(): string
    {
        return 'FoodListings_'.date('YmdHis');
    }
}
