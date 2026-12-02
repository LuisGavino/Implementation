<?php

namespace App\Support;

class Currency
{
    /**
     * Format an amount with the configured currency symbol, e.g. 2500 -> "₱2,500.00".
     * Accepts numbers, numeric strings ("2500.00") or symbol-prefixed strings such
     * as "₱2500" (non-digits are ignored there, matching how destination pricing is stored).
     */
    public static function format(int|float|string|null $amount): string
    {
        if (is_string($amount) && ! is_numeric($amount)) {
            $amount = static::numeric($amount);
        }

        return config('currency.symbol').number_format((float) $amount, (int) config('currency.decimals'));
    }

    /**
     * Extract the numeric amount from a pricing string such as "₱90000".
     */
    public static function numeric(?string $pricing): int
    {
        return (int) preg_replace('/[^\d]/', '', (string) $pricing);
    }
}
