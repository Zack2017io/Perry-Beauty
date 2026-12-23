<?php

namespace Modules\Loyalty\Enums;

enum PointReason: string
{
    case Order = 'order';
    case Refund = 'refund';
    case Reward = 'reward';
    case Adjusted = 'adjusted';
}
