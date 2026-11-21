<?php

namespace App\Support;

class Nearby
{
    public static function bound($query, float $lat, float $lng, float $km, string $prefix = 'restaurants.'): void
    {
        $dy = $km / 110;
        $lo = max(-90, $lat - $dy);
        $hi = min(90, $lat + $dy);
        $query->whereBetween($prefix.'latitude', [$lo, $hi]);
        $dx = min(180, $km / (110 * max(0.000001, cos(deg2rad(min(90, max(abs($lo), abs($hi))))))));
        if ($lng - $dx >= -180 && $lng + $dx <= 180) {
            $query->whereBetween($prefix.'longitude', [$lng - $dx, $lng + $dx]);
        }
    }
}
