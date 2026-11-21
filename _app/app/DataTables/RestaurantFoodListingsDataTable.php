<?php

namespace App\DataTables;

use App\Models\FoodListing;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RestaurantFoodListingsDataTable extends DataTable
{
    /**
     * Keep in sync with the `status` values written in
     * FoodListingController::store() and the expiry job (active, sold_out, expired).
     */
    protected array $statusLabels = [
        'active' => 'চালু',
        'sold_out' => 'শেষ',
        'expired' => 'মেয়াদ শেষ',
    ];

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('card', function (FoodListing $listing) {
                $photo = $listing->image_url
                    ? asset('storage/'.$listing->image_url)
                    : FoodListing::resolveImageUrl(null);

                $statusLabel = $this->statusLabels[$listing->status] ?? $listing->status;

                $pickupWindow = $listing->status === 'expired'
                    ? 'শেষ হয়েছে '.Carbon::parse($listing->pickup_end_time)->format('g:i A')
                    : Carbon::parse($listing->pickup_start_time)->format('g:i A')
                    .' – '.Carbon::parse($listing->pickup_end_time)->format('g:i A');

                $save = $listing->status === 'sold_out'
                    ? 'সব বিক্রি'
                    : $listing->discount_percent.'% ছাড়';

                // Defensive: relation may be null for broken/legacy records
                // (deleted category, deleted unit, or a validation gap that
                // let food_category_id / item_unit_id slip through as null).
                $unitName = $listing->itemUnit->name ?? '—';

                // Pickup-time badge sits top-right on the photo (status badge
                // is top-left, save/discount pill is bottom-right). Uses the
                // expired-state color when the window has passed.
                $pickupBadgeClass = $listing->status === 'expired' ? ' is-expired' : '';

                // বিক্রির পরিমাণ অনুযায়ী প্রগ্রেস বার: বিক্রি ০ হলে ফাঁকা, বিক্রি বাড়লে ভরবে
                $qty = max(1, (int) $listing->quantity);
                $left = max(0, (int) $listing->remaining_quantity);
                $sold = min($qty, max(0, $qty - $left));
                $pct = (int) round($sold / $qty * 100);

                if ($listing->status === 'sold_out') {
                    $pct = 100;
                    $barColor = 'var(--clay, #c8553d)';       // লাল: সব বিক্রি
                } elseif ($listing->status === 'expired') {
                    $barColor = '#9aa39d';                    // ধূসর
                } elseif ($pct <= 50) {
                    $barColor = 'var(--primary, #1f7a4d)';    // সবুজ
                } elseif ($pct <= 80) {
                    $barColor = '#e0a31b';                    // হলুদ
                } else {
                    $barColor = 'var(--clay, #c8553d)';       // লাল: প্রায় শেষ
                }

                // শিরোনামের পাশের স্ট্যাটাস চিপ: [ব্যাকগ্রাউন্ড, লেখার রঙ, আইকন]
                $chips = [
                    'active' => ['#e4f2ea', '#17633d', 'fa-circle-check'],
                    'sold_out' => ['#fde8e4', '#b23a24', 'fa-ban'],
                    'expired' => ['#eceeed', '#5f6a63', 'fa-clock-rotate-left'],
                ];
                [$chipBg, $chipFg, $chipIcon] = $chips[$listing->status] ?? ['#eceeed', '#5f6a63', 'fa-circle-info'];

                return '
                    <article class="rest-listing-card status-'.e($listing->status).'" data-status="'.e($listing->status).'">
                        <div class="thumb">
                            <img class="'.(!$listing->image_url ? 'food-placeholder' : '').'" src="'.$photo.'" alt="'.e($listing->name).'" loading="lazy">
                            <span class="pickup-badge'.$pickupBadgeClass.'"><i class="fa-regular fa-clock"></i> '.e($pickupWindow).'</span>
                            <span class="save">'.e($save).'</span>
                        </div>
                        <div class="body">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <h3 class="title mb-0" style="min-width:0">'.e($listing->name).'</h3>
                                <span style="flex-shrink:0;display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:999px;font-size:.9rem;font-weight:700;white-space:nowrap;background:'.$chipBg.';color:'.$chipFg.'">
                                    <i class="fa-solid '.$chipIcon.'"></i>'.e($statusLabel).'
                                </span>
                            </div>
                            <div class="item-qty text-muted small">প্রতি অর্ডারে '.$listing->item_quantity.' '.e($unitName).'</div>
                            <div class="d-flex align-items-baseline gap-2 mt-2">
                                <span class="price-new">৳'.$listing->discounted_price.'</span>
                                <span class="price-old">৳'.$listing->original_price.'</span>
                            </div>  
                            <div class="stock" data-stock="'.$listing->remaining_quantity.'/'.$listing->quantity.'">
                                <div class="row-t"><span>'.$listing->remaining_quantity.' টি বাকি</span><span>'.$listing->quantity.' টির মধ্যে</span></div>
                               <div class="track"><i style="width:'.$pct.'%;background:'.$barColor.'"></i></div>
                            </div>  
                          
                        </div>
                    </article>';
            })
            ->filterColumn('card', function ($query, $keyword) {
                $query->where('name', 'like', "%{$keyword}%");
            })
            ->rawColumns(['card'])
            ->setRowId('id');
    }

    public function query(FoodListing $model): QueryBuilder
    {
        $restaurant = Auth::guard('restaurant')->user();

        $query = $model->newQuery()
            ->with(['itemUnit', 'foodCategory'])
            ->where('restaurant_id', $restaurant->id)
            ->where('is_draft', false)
            ->where('pickup_date', today()->toDateString())
            ->orderByDesc('created_at');
        // Custom status tab filter — sent by the frontend as ?status_filter=active|sold_out|expired
        $status = request('status_filter', 'all');
        if ($status !== 'all' && array_key_exists($status, $this->statusLabels)) {
            $query->where('status', $status);
        }

        return $query->select([
            'id',
            'name',
            'image_url',
            'status',
            'discount_percent',
            'discounted_price',
            'original_price',
            'remaining_quantity',
            'quantity',
            'item_quantity',
            'item_unit_id',
            'food_category_id',
            'pickup_start_time',
            'pickup_end_time',
        ]);
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('foodListingsTable')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->pagingType('simple')
            ->ordering(false)
            ->lengthChange(false)
            ->searching(true)
            ->dom("<'listing-grid'rt><'dt-footer'p>")
            ->parameters([
                'pageLength' => 12,
                'processing' => false,
                'language' => [
                    'searchPlaceholder' => 'খাবারের নাম খুঁজুন',
                    'zeroRecords' => '',
                    'emptyTable' => '',
                    'processing' => '',
                ],
            ]);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('card')->title('')->orderable(false),
        ];
    }

    public function filename(): string
    {
        return 'FoodListings_'.date('YmdHis');
    }
}

