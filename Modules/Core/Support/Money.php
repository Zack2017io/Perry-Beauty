<?php

namespace Modules\Core\Support;

/**
 * Adds up money as whole cents, because decimals lose cents.
 */
class Money
{
    public static function cents(string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function amount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
