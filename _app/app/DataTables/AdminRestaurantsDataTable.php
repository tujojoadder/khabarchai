<?php

namespace App\DataTables;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AdminRestaurantsDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('name', function (Restaurant $r) {
                $img = FoodListing::resolveResturantImageUrl($r->logo_url);

                return '
                    <div class="entity-cell">
                        <img src="'.e($img).'" alt="'.e($r->name).'">
                        <div>
                            <div class="cell-title">'.e($r->name).'</div>
                            <div class="cell-sub">'.e($r->user_name).'</div>
                            <div class="cell-sub">'.e($r->phone ?: '—').'</div>
                        </div>
                    </div>';
            })
            // name + user_name + owner + phone diye search hobe
            ->filterColumn('name', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('restaurants.name', 'like', "%{$keyword}%")
                        ->orWhere('restaurants.user_name', 'like', "%{$keyword}%")
                        ->orWhere('restaurants.phone', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('owner_name', function ($query, $keyword) {
                $query->where('restaurants.owner_name', 'like', "%{$keyword}%");
            })
            ->filterColumn('address', function ($query, $keyword) {
                $query->where('restaurants.address', 'like', "%{$keyword}%");
            })
            ->editColumn('owner_name', fn (Restaurant $r) => e($r->owner_name ?: '—'))
            ->editColumn('address', fn (Restaurant $r) => e($r->address ?: '—'))
            // restaurants.rating (Rating table theke sync kora) + rating_count
            ->editColumn('rating', function (Restaurant $r) {
                if ((int) $r->rating_count == 0) {
                    return '<span class="text-muted">—</span>';
                }

                return '<span class="rating-pill"><i class="fa-solid fa-star"></i> '
                    .number_format((float) $r->rating, 1)
                    .' <small class="text-muted">('.(int) $r->rating_count.')</small></span>';
            })
            ->editColumn('orders_count', fn (Restaurant $r) => (int) $r->orders_count)
            // alias column — order by alias, qualified column na
            ->orderColumn('orders_count', 'orders_count $1')
            ->orderColumn('rating', 'restaurants.rating $1')
            ->addColumn('status_badge', function (Restaurant $r) {
                if ($r->is_blocked) {
                    return '<span class="status-badge status-danger">ব্লকড</span>';
                }

                return match ($r->status) {
                    'approved' => '<span class="status-badge status-success">সক্রিয়</span>',
                    'rejected' => '<span class="status-badge status-danger">বাতিল</span>',
                    default => '<span class="status-badge status-warning">পেন্ডিং</span>',
                };
            })
            ->addColumn('actions', function (Restaurant $r) {
                $id = (int) $r->id;
                $name = e($r->name);

                $item = fn (string $action, string $icon, string $label, string $class = '') => '<li><a class="dropdown-item '.$class.'" href="#" data-action="'.$action.'" data-id="'.$id.'" data-name="'.$name.'">'
                    .'<i class="'.$icon.'"></i> '.$label.'</a></li>';

                $view = $item('view', 'fa-regular fa-eye', 'বিস্তারিত দেখুন');

                $canApprove = auth('admin')->user()->canAccess('restaurants.approve');
                $canBlock = auth('admin')->user()->canAccess('restaurants.block');
                $statusBtn = match (true) {
                    $r->is_blocked && $canBlock => $item('unblock', 'fa-solid fa-check', 'আনব্লক করুন', 'text-success'),
                    $r->status === 'pending' && $canApprove => $item('approve', 'fa-solid fa-check', 'অনুমোদন করুন', 'text-success')
                        .$item('reject', 'fa-solid fa-xmark', 'বাতিল করুন', 'text-danger'),
                    $r->status === 'rejected' && $canApprove => $item('approve', 'fa-solid fa-rotate-left', 'আবার অনুমোদন করুন', 'text-success'),
                    $canBlock && !$r->is_blocked && $r->status === 'approved' => $item('block', 'fa-solid fa-ban', 'ব্লক করুন', 'text-danger'),
                    default => '',
                };

                $delete = !auth('admin')->user()->canAccess('restaurants.delete') ? '' : '<li><hr class="dropdown-divider"></li>'
                    .$item('delete', 'fa-regular fa-trash-can', 'মুছে ফেলুন', 'text-danger');

                return '
                    <div class="dropdown action-dropdown">
                        <button class="btn" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            '.$view.$statusBtn.$delete.'
                        </ul>
                    </div>';
            })
            ->rawColumns(['name', 'rating', 'status_badge', 'actions'])
            ->setRowId('id');
    }

    public function query(Restaurant $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->select([
                'restaurants.id',
                'restaurants.name',
                'restaurants.user_name',
                'restaurants.owner_name',
                'restaurants.phone',
                'restaurants.address',
                'restaurants.logo_url',
                'restaurants.status',
                'restaurants.is_blocked',
                'restaurants.rating',
                'restaurants.rating_count',
                'restaurants.created_at',
            ])
            ->addSelect('restaurants.orders_count');

        $query = \App\Support\RestaurantFilters::apply($query, \App\Support\RestaurantFilters::validated(request()));

        // Status filter (dropdown theke ashe): all | active | pending | blocked | rejected
        return match (request('status')) {
            'active' => $query->where('restaurants.status', 'approved')->where('restaurants.is_blocked', false),
            'pending' => $query->where('restaurants.status', 'pending'),
            'blocked' => $query->where('restaurants.is_blocked', true),
            'rejected' => $query->where('restaurants.status', 'rejected'),
            default => $query,
        };
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('restaurantsTable')
            ->columns($this->getColumns())
            ->ajax([
                'url' => route('admin.restaurants'),
                'data' => 'function (d) { d.status = $("#statusFilter").val(); d.q = $("#restaurantSearch").val(); ["restaurant_name","phone","email","owner_name"].forEach(function(k){ d[k] = $("[data-restaurant-filter="+k+"]").val(); }); }',
            ])
            ->orderBy(5, 'desc') // newest first (hidden created_at column)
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
            Column::make('name')->title('রেস্টুরেন্ট'),
            Column::make('owner_name')->title('মালিক'),
            Column::make('address')->title('এলাকা'),
            Column::make('rating')->title('রেটিং')->searchable(false),
            Column::make('orders_count')->title('মোট অর্ডার')->searchable(false),
            Column::make('created_at')->title('')->visible(false)->searchable(false),
            Column::make('status_badge')->title('স্ট্যাটাস')->orderable(false)->searchable(false),
            Column::make('actions')->title('অ্যাকশন')->orderable(false)->searchable(false)->addClass('text-end'),
        ];
    }

    public function filename(): string
    {
        return 'Restaurants_'.date('YmdHis');
    }
}
