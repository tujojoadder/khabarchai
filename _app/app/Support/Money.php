<?php

namespace App\Support;

/** Integer paisa for checkout arithmetic; rates use integer hundredths of one percent. */
class Money
{
    public static function minor(int|float|string $amount): int
    {
        $value = is_float($amount) ? number_format($amount, 2, '.', '') : (string) $amount;
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $value, $m)) {
            throw new \InvalidArgumentException('Money requires at most two decimal places');
        }

        if (strlen(ltrim($m[2], '0')) > 12) {
            throw new \InvalidArgumentException('Money exceeds supported range');
        }

        return ($m[1] === '-' ? -1 : 1) * ((int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0'));
    }

    public static function percentage(int|float|string $amount, int|float|string $rate): float
    {
        $minor = self::minor($amount);
        $basis = self::minor($rate);
        if ($minor < 0 || $basis < 0 || $basis > 10000) {
            throw new \InvalidArgumentException('Invalid amount or percentage');
        }

        return intdiv($minor * $basis + 5000, 10000) / 100;
    }
}
