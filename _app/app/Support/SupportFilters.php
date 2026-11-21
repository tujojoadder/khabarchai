<?php

namespace App\Support;

use App\Http\Controllers\Restaurant\SupportController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportFilters
{
    public static function validated(Request $request): array
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:open,in_progress,resolved'],
            'category' => ['nullable', 'string', Rule::in(array_keys(SupportController::CATEGORIES))],
            'urgent' => ['nullable', 'string', 'in:1'],
        ]);
        foreach ($data as $key => $value) {
            $data[$key] = trim($value ?? '');
        }

        return $data;
    }

    public static function apply($query, array $filters, bool $admin = false)
    {
        foreach (['status', 'category'] as $column) {
            if (($filters[$column] ?? '') !== '') {
                $query->where($column, $filters[$column]);
            }
        }
        if (($filters['urgent'] ?? '') === '1') {
            $query->where('is_urgent', true);
        }
        if (($search = $filters['q'] ?? '') !== '') {
            $like = '%'.addcslashes($search, '_%\\').'%';
            $ticketId = ltrim($search, '#');
            $query->where(function ($q) use ($like, $ticketId, $admin) {
                $q->where('order_ref', 'like', $like)->orWhere('message', 'like', $like);
                if (ctype_digit($ticketId)) {
                    $q->orWhere('id', $ticketId);
                }
                if ($admin) {
                    $q->orWhere(function ($restaurant) use ($like) {
                        $restaurant->where('user_type', 'restaurant')->whereHas('restaurant', fn ($shop) => $shop->where('name', 'like', $like));
                    });
                }
            });
        }

        return $query;
    }
}
