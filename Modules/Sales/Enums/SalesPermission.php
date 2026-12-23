<?php

namespace Modules\Sales\Enums;

enum SalesPermission: string
{
    case ViewOrders = 'sales::orders::view';
    case ManageDiscounts = 'sales::discounts::manage';
    case ManageOrders = 'sales::orders::manage';
    case RefundOrders = 'sales::orders::refund';
    case ManageShipping = 'sales::shipping::manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewOrders => 'View orders',
            self::ManageDiscounts => 'Add and change discounts',
            self::ManageOrders => 'Ship orders, and cancel them with a full refund',
            self::RefundOrders => 'Refund part or all of an order',
            self::ManageShipping => 'Manage shipping zones and prices',
        };
    }
}
