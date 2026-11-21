<?php

namespace App\Support;

use Illuminate\Http\Request;

class RestaurantFilters
{
    public static function validated(Request $request): array
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'restaurant_name' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'string', 'max:255'], 'owner_name' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', 'string', 'in:active,pending,blocked,rejected']]);
        foreach ($data as $key => $value) {
            $data[$key] = is_string($value) ? trim($value) : '';
        }
        foreach (['q', 'phone'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = strtr($data[$key], array_combine(preg_split('//u', '০১২৩৪৫৬৭৮৯', -1, PREG_SPLIT_NO_EMPTY), range(0, 9)));
            }
        }

        return $data;
    }

    public static function apply($query, array $filters)
    {
        if (($value = $filters['q'] ?? '') !== '') {
            $like = '%'.addcslashes($value, '_%\\').'%';
            $query->where(function ($q) use ($like) {
                foreach (['name', 'phone', 'email', 'owner_name', 'user_name', 'address'] as $column) {
                    $q->orWhere('restaurants.'.$column, 'like', $like);
                }
            });
        }
        foreach (['restaurant_name' => 'name', 'phone' => 'phone', 'email' => 'email', 'owner_name' => 'owner_name'] as $key => $column) {
            if (($value = $filters[$key] ?? '') !== '') {
                $query->where('restaurants.'.$column, 'like', '%'.addcslashes($value, '_%\\').'%');
            }
        }

        return $query;
    }
}
