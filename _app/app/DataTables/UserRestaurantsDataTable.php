<?php

namespace App\DataTables;

use App\Models\Restaurant;
use App\Support\Nearby;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class UserRestaurantsDataTable extends DataTable
{
    public const RADIUS_KM = 5;                 // default radius (km)

    public const RADIUS_OPTIONS = [5, 7, 10];    // radius filter-e jeta jeta select kora jabe

    public const PAGE_SIZE = 4;

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            // Each row = one existing "shop-card-pro" card (same markup as before)
            ->addColumn('card', fn (Restaurant $r) => view('user.home.partials.restaurant-card', ['r' => $r])->render())
            ->rawColumns(['card'])
            ->setRowId('id');
    }

    public function query(Restaurant $model): QueryBuilder
    {
        $loc = auth('web')->user()->locations()->where('is_default', true)->first();

        return $model->newQuery()
            ->select('restaurants.*')
            ->selectRaw(
                '(6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))) AS distance_km',
                [$loc->latitude, $loc->longitude, $loc->latitude]
            )
            ->where('status', 'approved')
            ->where('is_blocked', false)
            ->where(function ($q) use ($loc) {
                Nearby::bound($q, (float) $loc->latitude, (float) $loc->longitude, $this->radius());
            })
            // Filter by restaurant type (sent from the chips as ?type_id=)
            ->when(request()->input('type_id'), fn ($q, $id) => $q->where('restaurant_type_id', $id))
            ->when(request()->input('q'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->having('distance_km', '<=', $this->radius())
            ->orderBy('distance_km');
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
            ->setTableId('shopsTable')
            ->columns([
                Column::make('card')->title('')->orderable(false)->searchable(false),
            ])
            ->ajax([
                'url' => route('user.home'),
                'data' => 'function (d) { d.type_id = $("#category-chips .chip.active").data("type-id") || ""; d.q = $("#searchInput").val() || ""; d.radius = $("#radiusFilter").val() || ""; }',
            ])
            ->ordering(false)
            ->pageLength(self::PAGE_SIZE)
            ->dom('rt') // no length / search / pagination UI -> same as before (nearest 12)
            ->parameters([
                'drawCallback' => 'function () { window.renderShopCards(this.api()); }',
            ]);
    }

    protected function filename(): string
    {
        return 'Restaurants_'.date('YmdHis');
    }
}
