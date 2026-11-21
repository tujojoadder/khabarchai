<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\AdminCustomersDataTable;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\AccountLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(AdminCustomersDataTable $dataTable)
    {
        // Normal request -> admin.customers.index, AJAX -> DataTable JSON
        return $dataTable->render('admin.customers.index', ['stats' => $this->stats()]);
    }

    /** "বিস্তারিত দেখুন" modal-er data (JSON) */
    public function show(User $user): JsonResponse
    {
        $user = User::withCustomerStats()->findOrFail($user->id);

        $byStatus = (object) ['collected' => $user->collected_count, 'no_show' => $user->no_show_count, 'upcoming' => $user->ongoing_count];

        $orders = $user->orders()
            ->whereIn('payment_status', ['paid', 'refund_due'])
            ->with('restaurant:id,name')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $o) => [
                'code' => $o->pickup_code,
                'food' => $o->food_name,
                'restaurant' => $o->restaurant?->name ?? '—',
                'quantity' => (int) $o->quantity,
                'subtotal' => $this->money($o->subtotal),
                'status' => $this->orderStatusLabel($o),
                'date' => $o->created_at?->format('d M Y'),
            ]);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'user_name' => $user->user_name,
            'email' => $user->email,
            'phone' => $user->phone ?: '—',
            'joined' => $user->created_at?->format('d M Y'),
            'blocked' => (bool) $user->is_blocked,
            'orders' => (int) $user->orders_count,
            'spent' => $this->money($user->total_spent),
            'collected' => (int) $byStatus->collected,
            'no_show' => (int) $byStatus->no_show,
            'upcoming' => (int) $byStatus->upcoming,
            'following' => $user->followedRestaurants()->count(),
            'location' => $user->locations()->where('is_default', true)->value('address') ?: '—',
            'recent' => $orders,
        ]);
    }

    /** Block <-> Unblock */
    public function toggleBlock(User $user): JsonResponse
    {
        $user = DB::transaction(function () use ($user) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $locked->forceFill(['is_blocked' => ! $locked->is_blocked])->save();
            if ($locked->is_blocked) {
                $locked->tokens()->delete();
            }
            return $locked;
        }, 3);

        return response()->json([
            'blocked' => $user->is_blocked,
            'message' => $user->is_blocked
                ? 'কাস্টমারকে ব্লক করা হয়েছে।'
                : 'কাস্টমারকে আনব্লক করা হয়েছে।',
            'stats' => $this->stats(),
        ]);
    }

    /** Soft delete. Pickup baki thaka paid order thakle mochha jabe na. */
    public function destroy(User $user): JsonResponse
    {
        app(AccountLifecycle::class)->remove('user', $user->id);

        return response()->json(['message' => 'রেকর্ড সরানো হয়েছে।', 'stats' => $this->stats()]);
    }

    private function stats(): array
    {
        $row = DB::table('platform_statistics')->where('id', 1)->first();

        return ['total' => (int) $row->users_total, 'active' => (int) $row->users_active, 'blocked' => (int) $row->users_blocked,
            'new_month' => User::where('created_at', '>=', now()->startOfMonth())->count()];
    }

    private function orderStatusLabel(Order $o): string
    {
        if ($o->payment_status === 'refund_due') {
            return 'রিফান্ড বাকি';
        }

        return match ($o->status) {
            'collected' => 'সংগৃহীত',
            'no_show' => 'নেয়নি',
            'cancelled' => 'বাতিল',
            default => 'পিকআপ বাকি',
        };
    }

    private function money(float|int|string|null $n): string
    {
        return '৳'.number_format((float) $n, 2);
    }
}
