<?php

namespace Modules\Sales\Enums;

enum DiscountKind: string
{
    case Percentage = 'percentage';
    case Amount = 'amount';
    case FreeDelivery = 'free_delivery';
}
