<?php

namespace App\DataTables;

use App\Models\FoodListing;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AdminFoodListingsDataTable extends DataTable
{
    /**
     * "প্রায় শেষ" = active, kintu stock moot-er 20% ba tar kom.
     * Filter (SQL) ar badge (PHP) dutoi ek-i niyom.
     */
    private const LOW_STOCK_SQL = 'food_listings.remaining_quantity * 5 <= food_listings.quantity';

    /** Badge class + label (controller-o ei method-i use kore) */
    public static function statusMeta(FoodListing $f): array
    {
        return match (true) {
            $f->status === 'expired' => ['status-neutral', 'মেয়াদোত্তীর্ণ'],
            $f->status === 'sold_out' => ['status-danger', 'স্টক শেষ'],
            $f->status === 'active' && $f->remaining_quantity * 5 <= $f->quantity => ['status-warning', 'প্রায় শেষ'],
            default => ['status-success', 'লাইভ'],
        };
    }

    public static function discountPercent(FoodListing $f): int
    {
        $old = (float) $f->original_price;

        return $old > 0
            ? (int) round(($old - (float) $f->discounted_price) / $old * 100)
            : 0;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('name', function (FoodListing $f) {
                return '
                    <div class="entity-cell">
                        <img class="food-thumb '.(!$f->image_url ? 'food-placeholder' : '').'" src="'.e($f->image_src).'" alt="'.e($f->name).'">
                        <div>
                            <div class="cell-title">'.e($f->name).'</div>
                            <div class="cell-sub">'.e($f->foodCategory?->name ?? '—').'</div>
                        </div>
                    </div>';
            })
            ->filterColumn('name', fn ($q, $kw) => $q->where('food_listings.name', 'like', "%{$kw}%"))
            ->orderColumn('name', 'food_listings.name $1')

            ->editColumn('restaurant_name', function (FoodListing $f) {
                return '
                    <div class="cell-title">'.e($f->restaurant_name ?? 'মুছে ফেলা রেস্টুরেন্ট').'</div>
                    <div class="cell-sub">'.e($f->restaurant_username ?? '').'</div>';
            })
            ->filterColumn('restaurant_name', function ($q, $kw) {
                $q->where(function ($q) use ($kw) {
                    $q->where('restaurants.name', 'like', "%{$kw}%")
                        ->orWhere('restaurants.user_name', 'like', "%{$kw}%");
                });
            })
            ->orderColumn('restaurant_name', 'restaurants.name $1')

            ->addColumn('price', function (FoodListing $f) {
                $off = static::discountPercent($f);

                return '
                    <div class="cell-title">৳ '.number_format((float) $f->discounted_price, 2).'</div>
                    <div class="cell-sub">
                        <span class="price-old">৳ '.number_format((float) $f->original_price, 2).'</span>'
                    .($off > 0 ? '<span class="discount-tag">'.$off.'% ছাড়</span>' : '').'
                    </div>';
            })
            ->orderColumn('price', 'food_listings.discounted_price $1')

            ->addColumn('stock', function (FoodListing $f) {
                return '
                    <div class="cell-title">'.(int) $f->remaining_quantity.' / '.(int) $f->quantity.'</div>
                    <div class="cell-sub">অর্ডার: '.(int) $f->confirmed_order.'</div>';
            })
            ->orderColumn('stock', 'food_listings.remaining_quantity $1')

            ->addColumn('pickup', fn (FoodListing $f) => e($f->pickupWindowLabel()))
            ->orderColumn('pickup', 'food_listings.pickup_date $1, food_listings.pickup_start_time $1')

            ->addColumn('status_badge', function (FoodListing $f) {
                [$class, $label] = static::statusMeta($f);

                return '<span class="status-badge '.$class.'">'.$label.'</span>';
            })

            ->addColumn('actions', function (FoodListing $f) {
                $delete = auth('admin')->user()->canAccess('food-listings.delete')
                    ? '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item text-danger" href="#" data-action="delete" data-id="'.$f->id.'" data-name="'.e($f->name).'"><i class="fa-solid fa-trash"></i> সরিয়ে ফেলুন</a></li>' : '';
                return '
                    <div class="dropdown action-dropdown">
                        <button class="btn" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" data-action="view" data-id="'.$f->id.'"><i class="fa-regular fa-eye"></i> বিস্তারিত দেখুন</a></li>
                            '.$delete.'
                        </ul>
                    </div>';
            })
            ->rawColumns(['name', 'restaurant_name', 'price', 'stock', 'status_badge', 'actions'])
            ->setRowId('id');
    }

    public function query(FoodListing $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->leftJoin('restaurants', 'restaurants.id', '=', 'food_listings.restaurant_id')
            ->select([
                'food_listings.id',
                'food_listings.restaurant_id',
                'food_listings.food_category_id',
                'food_listings.image_url',
                'food_listings.name',
                'food_listings.quantity',
                'food_listings.remaining_quantity',
                'food_listings.confirmed_order',
                'food_listings.original_price',
                'food_listings.discounted_price',
                'food_listings.pickup_date',
                'food_listings.pickup_start_time',
                'food_listings.pickup_end_time',
                'food_listings.status',
                'restaurants.name as restaurant_name',
                'restaurants.user_name as restaurant_username',
            ])
            ->with('foodCategory:id,name')
            ->where('food_listings.is_draft', false); // draft restaurant-er nijossho, admin-e dekhabe na

        if ($category = request('category')) {
            $query->where('food_listings.food_category_id', (int) $category);
        }

        // Status filter: live | low | sold_out | expired
        return match (request('status')) {
            'live' => $query->where('food_listings.status', 'active')
                ->whereRaw('NOT ('.self::LOW_STOCK_SQL.')'),
            'low' => $query->where('food_listings.status', 'active')
                ->whereRaw(self::LOW_STOCK_SQL),
            'sold_out' => $query->where('food_listings.status', 'sold_out'),
            'expired' => $query->where('food_listings.status', 'expired'),
            default => $query,
        };
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('foodTable')
            ->columns($this->getColumns())
            ->ajax([
                'url' => route('admin.food-listings'),
                'data' => 'function (d) { d.category = $("#categoryFilter").val(); d.status = $("#statusFilter").val(); }',
            ])
            ->orderBy(4, 'desc') // pickup somoy, notun age
            ->selectStyleSingle()
            ->dom(
                "<'dt-toolbar'<'dt-toolbar-length'l>>".
                    'rt'.
                    "<'dt-footer'<'dt-footer-info'i><'dt-footer-pagination'p>>"
            );
    }

    protected function getColumns(): array
    {
        return [
            Column::make('name')->title('খাবার'),
            Column::make('restaurant_name')->title('রেস্টুরেন্ট'),
            Column::make('price')->title('মূল্য')->searchable(false),
            Column::make('stock')->title('পরিমাণ বাকি')->searchable(false),
            Column::make('pickup')->title('পিকআপ সময়')->searchable(false),
            Column::make('status_badge')->title('স্ট্যাটাস')->orderable(false)->searchable(false),
            Column::make('actions')->title('অ্যাকশন')->orderable(false)->searchable(false)->addClass('text-end'),
        ];
    }

    public function filename(): string
    {
        return 'FoodListings_'.date('YmdHis');
    }
}
