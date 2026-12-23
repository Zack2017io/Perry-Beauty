<?php

namespace Modules\Inventory\Enums;

enum StockReason: string
{
    case Received = 'received';
    case Returned = 'returned';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Counted = 'counted';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Returned => 'Returned by a customer',
            self::Damaged => 'Damaged',
            self::Lost => 'Lost',
            self::Counted => 'Counted: set the exact number',
        };
    }

    /** How much the quantity entered changes the stock on hand. */
    public function change(int $quantity, int $onHand): int
    {
        return match ($this) {
            self::Received, self::Returned => $quantity,
            self::Damaged, self::Lost => -$quantity,
            self::Counted => $quantity - $onHand,
        };
    }
}
