<?php

namespace Modules\Sales\Enums;

enum OrderStatus: string
{
    /** The customer was sent to the payment page. Its items are reserved until they pay or time runs out. */
    case Unpaid = 'unpaid';
    case Placed = 'placed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /** @return list<self> When the customer has the items, or soon will, and may review them. */
    public static function reviewable(): array
    {
        return [self::Shipped, self::Delivered];
    }

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Placed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Unpaid, self::Delivered, self::Cancelled => [],
        };
    }
}
