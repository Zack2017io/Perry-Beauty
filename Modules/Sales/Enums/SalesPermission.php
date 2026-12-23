<?php

namespace Modules\Sales\Enums;

enum SalesPermission: string
{
    case ViewOrders = 'sales::orders::view';
    case ManageOrders = 'sales::orders::manage';
    case ManageShipping = 'sales::shipping::manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewOrders => 'View orders',
            self::ManageOrders => 'Ship and cancel orders',
            self::ManageShipping => 'Manage shipping zones and prices',
        };
    }
}
