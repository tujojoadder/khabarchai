<?php

namespace App\DataTables;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AdminOrdersDataTable extends DataTable
{
    /** payment_status -> [badge class, label]  (controller-o use kore) */
    public static function paymentMeta(string $status, bool $refunded = false): array
    {
        if ($status === 'refund_due' && $refunded) {
            return ['status-info', 'রিফান্ড হয়েছে'];
        }

        return match ($status) {
            'paid' => ['status-success', 'পরিশোধিত'],
            'pending' => ['status-warning', 'প্রক্রিয়াধীন'],
            'refund_due' => ['status-danger', 'রিফান্ড বাকি'],
            'failed' => ['status-danger', 'ব্যর্থ'],
            'cancelled' => ['status-neutral', 'বাতিল'],
            'expired' => ['status-neutral', 'মেয়াদ শেষ'],
            default => ['status-neutral', 'অপরিশোধিত'],
        };
    }

    /** Payment + order status mila ekta display status -> [badge class, label] */
    public static function statusMeta(Order $o): array
    {
        if ($o->payment_status === 'refund_due') {
            return $o->refunded_at
                ? ['status-success', 'রিফান্ড সম্পন্ন']
                : ['status-danger', 'রিফান্ড বাকি'];
        }

        if ($o->payment_status === 'pending') {
            return ['status-warning', 'পেমেন্টের অপেক্ষায়'];
        }

        if ($o->payment_status !== 'paid') {
            return ['status-neutral', 'বাতিল'];
        }

        return match ($o->status) {
            'collected' => ['status-success', 'পিকআপ সম্পন্ন'],
            'no_show' => ['status-danger', 'মিস পিকআপ'],
            'confirmed' => ['status-info', 'পিকআপ বাকি'],
            default => ['status-neutral', 'বাতিল'],
        };
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('order_no', function (Order $o) {
                return '
                    <div class="cell-title">#'.$o->id.'</div>
                    <div class="cell-sub">'.e($o->food_name).' × '.(int) $o->quantity.'</div>';
            })
            // order id / pickup code / khabar-er naam / transaction id diye search
            ->filterColumn('order_no', function ($q, $kw) {
                $id = ltrim(trim($kw), '#');

                $q->where(function ($q) use ($id, $kw) {
                    if (ctype_digit($id)) {
                        $q->orWhere('orders.id', (int) $id);
                    }
                    $q->orWhere('orders.pickup_code', 'like', "%{$kw}%")
                        ->orWhere('orders.food_name', 'like', "%{$kw}%")
                        ->orWhere('orders.transaction_id', 'like', "%{$kw}%")
                        ->orWhere('orders.refund_reference', 'like', "%{$kw}%");
                });
            })
            ->orderColumn('order_no', 'orders.id $1')

            ->editColumn('customer_name', function (Order $o) {
                return '
                    <div class="cell-title">'.e($o->customer_name ?? 'মুছে ফেলা কাস্টমার').'</div>
                    <div class="cell-sub">'.e($o->customer_email ?? '').'</div>';
            })
            ->filterColumn('customer_name', function ($q, $kw) {
                $q->where(function ($q) use ($kw) {
                    $q->where('users.name', 'like', "%{$kw}%")
                        ->orWhere('users.email', 'like', "%{$kw}%");
                });
            })
            ->orderColumn('customer_name', 'users.name $1')

            ->editColumn('restaurant_name', fn (Order $o) => e($o->restaurant_name ?? 'মুছে ফেলা রেস্টুরেন্ট'))
            ->filterColumn('restaurant_name', fn ($q, $kw) => $q->where('restaurants.name', 'like', "%{$kw}%"))
            ->orderColumn('restaurant_name', 'restaurants.name $1')

            ->addColumn('amount', function (Order $o) {
                return '
                    <div class="cell-title">৳ '.number_format((float) $o->subtotal, 2).'</div>
                    <div class="cell-sub">অগ্রিম ৳'.number_format((float) $o->advance_amount, 2).' · বাকি ৳'.number_format((float) $o->due_amount, 2).'</div>';
            })
            ->orderColumn('amount', 'orders.subtotal $1')

            ->addColumn('pay_badge', function (Order $o) {
                $refunded = $o->payment_status === 'refund_due' && $o->refunded_at;
                [$class, $label] = static::paymentMeta((string) $o->payment_status, (bool) $refunded);

                return '<span class="status-badge '.$class.'">'
                    .($refunded ? '<i class="fa-solid fa-check me-1"></i>' : '').$label.'</span>';
            })

            ->editColumn('created_at', function (Order $o) {
                return '
                    <div>'.$o->created_at?->format('d M Y').'</div>
                    <div class="cell-sub">'.$o->created_at?->format('g:i A').'</div>';
            })
            ->orderColumn('created_at', 'orders.created_at $1')

            ->addColumn('status_badge', function (Order $o) {
                [$class, $label] = static::statusMeta($o);
                $tick = ($o->payment_status === 'refund_due' && $o->refunded_at)
                    ? '<i class="fa-solid fa-check me-1"></i>' : '';

                return '<span class="status-badge '.$class.'">'.$tick.$label.'</span>';
            })

            ->addColumn('actions', function (Order $o) {
                $invoice = $o->payment_status === 'paid'
                    ? '<li><a class="dropdown-item" href="'.route('admin.orders.invoice', ['order' => $o->id, 'print' => 1]).'" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> ইনভয়েস প্রিন্ট</a></li>'
                    : '';

                $refund = '';
                if ($o->payment_status === 'refund_due' && auth('admin')->user()->canAccess('orders.refund')) {
                    $refund = '<li><hr class="dropdown-divider"></li>'.($o->refunded_at
                        ? '<li><span class="dropdown-item-text">রিফান্ডের রেকর্ড সংরক্ষিত</span></li>'
                        : '<li><a class="dropdown-item text-success" href="#" data-action="refund" data-id="'.$o->id.'"'
                        .' data-customer="'.e($o->customer_name ?? '').'"'
                        .' data-amount="৳'.number_format((float) $o->advance_amount, 2).'"'
                        .' data-paid="'.($o->paid_at?->format('Y-m-d') ?? '').'"><i class="fa-solid fa-check"></i> রিফান্ড সম্পন্ন করুন</a></li>');
                }

                return '
                    <div class="dropdown action-dropdown">
                        <button class="btn" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" data-action="view" data-id="'.$o->id.'"><i class="fa-regular fa-eye"></i> বিস্তারিত দেখুন</a></li>
                            '.$invoice.$refund.'
                        </ul>
                    </div>';
            })
            ->rawColumns(['order_no', 'customer_name', 'amount', 'pay_badge', 'created_at', 'status_badge', 'actions'])
            ->setRowId('id');
    }

    public function query(Order $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->leftJoin('users', 'users.id', '=', 'orders.user_id')
            ->leftJoin('restaurants', 'restaurants.id', '=', 'orders.restaurant_id')
            ->select([
                'orders.id',
                'orders.pickup_code',
                'orders.food_name',
                'orders.quantity',
                'orders.subtotal',
                'orders.advance_amount',
                'orders.due_amount',
                'orders.payment_status',
                'orders.status',
                'orders.created_at',
                'orders.paid_at',
                'orders.refunded_at',
                'users.name as customer_name',
                'users.email as customer_email',
                'restaurants.name as restaurant_name',
            ]);

        // Date range (created_at)
        $from = request('from');
        $to = request('to');
        if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $query->whereDate('orders.created_at', '>=', $from);
        }
        if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $query->whereDate('orders.created_at', '<=', $to);
        }

        // Status filter. Default = asol order (paid + refund_due); pending/failed ekhane dekhabe na.
        return match (request('status')) {
            'upcoming' => $query->where('orders.payment_status', 'paid')->where('orders.status', 'confirmed'),
            'collected' => $query->where('orders.payment_status', 'paid')->where('orders.status', 'collected'),
            'no_show' => $query->where('orders.payment_status', 'paid')->where('orders.status', 'no_show'),
            'refund_due' => $query->where('orders.payment_status', 'refund_due')->whereNull('orders.refunded_at'),
            'refunded' => $query->where('orders.payment_status', 'refund_due')->whereNotNull('orders.refunded_at'),
            'incomplete' => $query->whereNotIn('orders.payment_status', ['paid', 'refund_due']),
            default => $query->whereIn('orders.payment_status', ['paid', 'refund_due']),
        };
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('ordersTable')
            ->columns($this->getColumns())
            ->ajax([
                'url' => route('admin.orders'),
                'data' => 'function (d) { d.status = $("#statusFilter").val(); d.from = $("#dateFrom").val(); d.to = $("#dateTo").val(); }',
            ])
            ->orderBy(5, 'desc') // notun order age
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
            Column::make('order_no')->title('অর্ডার'),
            Column::make('customer_name')->title('কাস্টমার'),
            Column::make('restaurant_name')->title('রেস্টুরেন্ট'),
            Column::make('amount')->title('পরিমাণ')->searchable(false),
            Column::make('pay_badge')->title('পেমেন্ট')->orderable(false)->searchable(false),
            Column::make('created_at')->title('তারিখ')->searchable(false),
            Column::make('status_badge')->title('স্ট্যাটাস')->orderable(false)->searchable(false),
            Column::make('actions')->title('অ্যাকশন')->orderable(false)->searchable(false)->addClass('text-end'),
        ];
    }

    public function filename(): string
    {
        return 'Orders_'.date('YmdHis');
    }
}
