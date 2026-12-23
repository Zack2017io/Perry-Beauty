<?php

namespace Modules\Core\Support;

use NumberFormatter;

/**
 * Adds up money as whole cents, because decimals lose cents.
 */
class Money
{
    /** shortcut: only currencies with two decimals, count in each currency's own unit when a store needs yen */
    public static function hasCents(string $currency): bool
    {
        return (new NumberFormatter("en@currency={$currency}", NumberFormatter::CURRENCY))->getAttribute(NumberFormatter::FRACTION_DIGITS) === 2;
    }

    public static function cents(string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function amount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
