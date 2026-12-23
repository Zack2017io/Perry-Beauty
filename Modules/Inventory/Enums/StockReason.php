<?php

namespace Modules\Inventory\Enums;

enum StockReason: string
{
    case Received = 'received';
    case Returned = 'returned';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Counted = 'counted';
    case Sold = 'sold';
    case Cancelled = 'cancelled';

    /** @return list<self> What a person may enter. Orders record the others themselves. */
    public static function manual(): array
    {
        return [self::Received, self::Returned, self::Damaged, self::Lost, self::Counted];
    }

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Returned => 'Returned by a customer',
            self::Damaged => 'Damaged',
            self::Lost => 'Lost',
            self::Counted => 'Counted: set the exact number',
            self::Sold => 'Sold',
            self::Cancelled => 'Order cancelled',
        };
    }

    /** How much the quantity entered changes the stock on hand. */
    public function change(int $quantity, int $onHand): int
    {
        return match ($this) {
            self::Received, self::Returned, self::Cancelled => $quantity,
            self::Damaged, self::Lost, self::Sold => -$quantity,
            self::Counted => $quantity - $onHand,
        };
    }
}
