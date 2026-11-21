<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountLifecycle
{
    public function remove(string $kind, int $id): void
    {
        [$model,$fk] = match ($kind) {
            'user' => [User::class, 'user_id'],'restaurant' => [Restaurant::class, 'restaurant_id'],'listing' => [FoodListing::class, 'food_listing_id'],default => throw new \InvalidArgumentException('Invalid resource')
        };
        DB::transaction(function () use ($model, $fk, $id) {
            $record = $model::whereKey($id)->lockForUpdate()->firstOrFail();
            if (Order::where($fk, $id)->whereIn('payment_status', ['pending', 'paid'])->where('status', 'confirmed')->exists()) {
                throw ValidationException::withMessages(['record' => 'পেমেন্ট বা pickup বাকি অর্ডার থাকলে এটি সরানো যাবে না।']);
            }
            $record->delete();
        }, 3);
    }
}
