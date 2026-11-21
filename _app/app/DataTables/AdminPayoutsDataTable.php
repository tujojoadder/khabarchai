<?php

namespace App\DataTables;

use App\Models\FoodListing;
use App\Models\RestaurantPayout;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AdminPayoutsDataTable extends DataTable
{
    /** payout -> [badge class, label]  (controller-o use kore) */
    public static function statusMeta(RestaurantPayout $p): array
    {
        return match (true) {
            $p->status === 'settled' => ['status-neutral', 'নিষ্পত্তি — প্রদেয় টাকা নেই'],
            $p->status === 'paid' => ['status-success', 'পরিশোধিত'],
            $p->status === 'carried' && $p->carried_to_payout_id => ['status-neutral', 'পরের পেআউটে যোগ হয়েছে'],
            $p->status === 'carried' => ['status-info', 'পরের সপ্তাহে জমা'],
            default => ['status-warning', 'পরিশোধ বাকি'],
        };
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('restaurant_name', function (RestaurantPayout $p) {
                $img = FoodListing::resolveResturantImageUrl($p->logo_url);

                return '
                    <div class="entity-cell">
                        <img src="'.e($img).'" alt="'.e($p->restaurant_name).'">
                        <div>
                            <div class="cell-title">'.e($p->restaurant_name ?? 'মুছে ফেলা রেস্টুরেন্ট').'</div>
                            <div class="cell-sub">'.e($p->restaurant_phone ?? '').'</div>
                        </div>
                    </div>';
            })
            ->filterColumn('restaurant_name', function ($q, $kw) {
                $q->where(function ($q) use ($kw) {
                    $q->where('restaurants.name', 'like', "%{$kw}%")
                        ->orWhere('restaurants.user_name', 'like', "%{$kw}%")
                        ->orWhere('restaurants.phone', 'like', "%{$kw}%")
                        ->orWhere('restaurant_payouts.reference', 'like', "%{$kw}%")
                        ->orWhere('restaurant_payouts.payout_account_number', 'like', "%{$kw}%");
                });
            })
            ->orderColumn('restaurant_name', 'restaurants.name $1')

            // soptah + kobe taka dewar kotha
            ->addColumn('week', function (RestaurantPayout $p) {
                $from = $p->week_start;
                $to = $p->week_end;
                $payFrom = $from->copy()->addDays(7);
                $payTo = $from->copy()->addDays(8);

                return '
                    <div class="cell-title">'.$from->format('d M').' – '.$to->format('d M Y').'</div>
                    <div class="cell-sub">দেওয়ার সময়: '.$payFrom->format('d M').' – '.$payTo->format('d M').'</div>';
            })
            ->orderColumn('week', 'restaurant_payouts.week_start $1')

            ->editColumn('orders_count', fn (RestaurantPayout $p) => (int) $p->orders_count)
            ->orderColumn('orders_count', 'restaurant_payouts.orders_count $1')

            // pathanor taka = ei soptah + ager jhule asha
            ->addColumn('amount', function (RestaurantPayout $p) {
                $sub = 'এই সপ্তাহ ৳'.number_format((float) $p->amount, 2);

                if ((float) $p->carried_in > 0) {
                    $sub .= ' + আগের ৳'.number_format((float) $p->carried_in, 2);
                }

                return '
                    <div class="cell-title">৳ '.number_format((float) $p->total_amount, 2).'</div>
                    <div class="cell-sub">'.$sub.'</div>';
            })
            ->orderColumn('amount', 'restaurant_payouts.total_amount $1')

            ->editColumn('payout_method', function (RestaurantPayout $p) {
                if (! $p->payout_method) {
                    return '<span class="text-danger"><i class="fa-solid fa-triangle-exclamation"></i> অ্যাকাউন্ট নেই</span>';
                }

                return '
                    <div class="cell-title">'.e($p->payout_method).'</div>
                    <div class="cell-sub">'.e($p->payout_account_holder_name ?? '').'</div>';
            })
            ->orderColumn('payout_method', 'restaurant_payouts.payout_method $1')

            ->addColumn('status_badge', function (RestaurantPayout $p) {
                [$class, $label] = static::statusMeta($p);

                $extra = $p->isPaid() && $p->paid_at
                    ? '<div class="cell-sub">'.$p->paid_at->format('d M Y').'</div>'
                    : '';

                return '<span class="status-badge '.$class.'">'.$label.'</span>'.$extra;
            })

            ->addColumn('actions', function (RestaurantPayout $p) {
                $id = (int) $p->id;

                $item = fn (string $action, string $icon, string $label, string $class = '', string $extra = '') => '<li><a class="dropdown-item '.$class.'" href="#" data-action="'.$action.'" data-id="'.$id.'"'.$extra.'>'
                    .'<i class="'.$icon.'"></i> '.$label.'</a></li>';

                $view = $item('view', 'fa-regular fa-eye', 'বিস্তারিত দেখুন');

                $action = '';
                if ($p->isPending() && auth('admin')->user()->canAccess('payouts.pay')) {
                    $data = ' data-name="'.e($p->restaurant_name ?? '').'"'
                        .' data-amount="৳'.number_format((float) $p->total_amount, 2).'"'
                        .' data-account="'.e($p->payout_method ?? '').'"';

                    $action = '<li><hr class="dropdown-divider"></li>'
                        .$item('pay', 'fa-solid fa-check', 'পরিশোধ সম্পন্ন করুন', 'text-success', $data);
                }

                return '
                    <div class="dropdown action-dropdown">
                        <button class="btn" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            '.$view.$action.'
                        </ul>
                    </div>';
            })
            ->rawColumns(['restaurant_name', 'week', 'amount', 'payout_method', 'status_badge', 'actions'])
            ->setRowId('id');
    }

    public function query(RestaurantPayout $model): QueryBuilder
    {
        // restaurant soft-delete hole-o payout dekhabe, tai leftJoin (deleted_at check nai)
        $query = $model->newQuery()
            ->leftJoin('restaurants', 'restaurants.id', '=', 'restaurant_payouts.restaurant_id')
            ->select([
                'restaurant_payouts.id',
                'restaurant_payouts.restaurant_id',
                'restaurant_payouts.week_start',
                'restaurant_payouts.week_end',
                'restaurant_payouts.orders_count',
                'restaurant_payouts.amount',
                'restaurant_payouts.carried_in',
                'restaurant_payouts.total_amount',
                'restaurant_payouts.status',
                'restaurant_payouts.carried_to_payout_id',
                'restaurant_payouts.payout_method',
                'restaurant_payouts.payout_account_holder_name',
                'restaurant_payouts.reference',
                'restaurant_payouts.paid_at',
                'restaurants.name as restaurant_name',
                'restaurants.phone as restaurant_phone',
                'restaurants.logo_url as logo_url',
            ]);

        // Soptah filter (Shukrobar-er tarikh, Y-m-d)
        $week = request('week');
        if ($week && preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
            $query->where('restaurant_payouts.week_start', $week);
        }

        // Status filter: all | pending | paid | carried
        return match (request('status')) {
            'pending' => $query->where('restaurant_payouts.status', 'pending'),
            'paid' => $query->where('restaurant_payouts.status', 'paid'),
            // shudhu ekhono jhule thaka-gulo (jegulo porer payout-e mishe gechhe segulo noy)
            'carried' => $query->where('restaurant_payouts.status', 'carried')
                ->whereNull('restaurant_payouts.carried_to_payout_id'),
            default => $query,
        };
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('payoutsTable')
            ->columns($this->getColumns())
            ->ajax([
                'url' => route('admin.payouts'),
                'data' => 'function (d) { d.status = $("#statusFilter").val(); d.week = $("#weekFilter").val(); }',
            ])
            ->orderBy(5, 'desc') // notun soptah age (hidden week_start column)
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
            Column::make('restaurant_name')->title('রেস্টুরেন্ট'),
            Column::make('week')->title('সপ্তাহ')->searchable(false),
            Column::make('orders_count')->title('অর্ডার')->searchable(false),
            Column::make('amount')->title('পরিমাণ')->searchable(false),
            Column::make('payout_method')->title('অ্যাকাউন্ট'),
            Column::make('week_start')->title('')->visible(false)->searchable(false),
            Column::make('status_badge')->title('স্ট্যাটাস')->orderable(false)->searchable(false),
            Column::make('actions')->title('অ্যাকশন')->orderable(false)->searchable(false)->addClass('text-end'),
        ];
    }

    public function filename(): string
    {
        return 'Payouts_'.date('YmdHis');
    }
}
