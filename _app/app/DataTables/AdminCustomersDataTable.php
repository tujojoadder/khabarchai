<?php

namespace App\DataTables;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AdminCustomersDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('name', function (User $u) {
                return '
                    <div class="entity-cell">
                        <img class="customer-avatar" src="'.asset('assets/images/avater.png').'" alt="'.e($u->name).'">
                        <div>
                            <div class="cell-title">'.e($u->name).'</div>
                            <div class="cell-sub">'.e($u->email).'</div>
                        </div>
                    </div>';
            })
            // name + user_name + email — tinta-ye search hobe
            ->filterColumn('name', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('users.name', 'like', "%{$keyword}%")
                        ->orWhere('users.user_name', 'like', "%{$keyword}%")
                        ->orWhere('users.email', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('phone', function ($query, $keyword) {
                $query->where('users.phone', 'like', "%{$keyword}%");
            })
            ->editColumn('phone', fn (User $u) => $u->phone ? e($u->phone) : '—')
            ->editColumn('created_at', fn (User $u) => $u->created_at?->format('d M Y') ?? '—')
            ->editColumn('orders_count', fn (User $u) => (int) $u->orders_count)
            ->editColumn('total_spent', fn (User $u) => '৳'.number_format((float) $u->total_spent, 2))
            // alias column — order by alias, qualified column na
            ->orderColumn('orders_count', 'orders_count $1')
            ->orderColumn('total_spent', 'total_spent $1')
            ->addColumn('status_badge', function (User $u) {
                return $u->is_blocked
                    ? '<span class="status-badge status-danger">ব্লকড</span>'
                    : '<span class="status-badge status-success">সক্রিয়</span>';
            })
            ->addColumn('actions', function (User $u) {
                $toggle = $u->is_blocked
                    ? '<li><a class="dropdown-item text-success" href="#" data-action="unblock" data-id="'.$u->id.'" data-name="'.e($u->name).'"><i class="fa-solid fa-check"></i> আনব্লক করুন</a></li>'
                    : '<li><a class="dropdown-item text-danger" href="#" data-action="block" data-id="'.$u->id.'" data-name="'.e($u->name).'"><i class="fa-solid fa-ban"></i> ব্লক করুন</a></li>';
                if (! auth('admin')->user()->canAccess('customers.block')) {
                    $toggle = '';
                }
                $delete = auth('admin')->user()->canAccess('customers.delete')
                    ? '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item text-danger" href="#" data-action="delete" data-id="'.$u->id.'" data-name="'.e($u->name).'"><i class="fa-regular fa-trash-can"></i> মুছে ফেলুন</a></li>' : '';

                return '
                    <div class="dropdown action-dropdown">
                        <button class="btn" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" data-action="view" data-id="'.$u->id.'"><i class="fa-regular fa-eye"></i> বিস্তারিত দেখুন</a></li>
                            '.$toggle.'
                            '.$delete.'
                        </ul>
                    </div>';
            })
            ->rawColumns(['name', 'status_badge', 'actions'])
            ->setRowId('id');
    }

    public function query(User $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->select([
                'users.id',
                'users.name',
                'users.user_name',
                'users.email',
                'users.phone',
                'users.is_blocked',
                'users.created_at',
            ])
            ->withCustomerStats();

        // Status filter (dropdown theke ashe): all | active | blocked
        return match (request('status')) {
            'active' => $query->where('users.is_blocked', false),
            'blocked' => $query->where('users.is_blocked', true),
            default => $query,
        };
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('customersTable')
            ->columns($this->getColumns())
            ->ajax([
                'url' => route('admin.customers'),
                'data' => 'function (d) { d.status = $("#statusFilter").val(); }',
            ])
            ->orderBy(2, 'desc') // joined date, newest first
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
            Column::make('name')->title('কাস্টমার'),
            Column::make('phone')->title('ফোন নম্বর'),
            Column::make('created_at')->title('যোগদানের তারিখ')->searchable(false),
            Column::make('orders_count')->title('মোট অর্ডার')->searchable(false),
            Column::make('total_spent')->title('মোট খরচ')->searchable(false),
            Column::make('status_badge')->title('স্ট্যাটাস')->orderable(false)->searchable(false),
            Column::make('actions')->title('অ্যাকশন')->orderable(false)->searchable(false)->addClass('text-end'),
        ];
    }

    public function filename(): string
    {
        return 'Customers_'.date('YmdHis');
    }
}
