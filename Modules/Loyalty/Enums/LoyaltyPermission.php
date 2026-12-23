<?php

namespace Modules\Loyalty\Enums;

enum LoyaltyPermission: string
{
    case ManageProgram = 'loyalty::program::manage';
    case ManagePoints = 'loyalty::points::manage';

    public function label(): string
    {
        return match ($this) {
            self::ManageProgram => 'Set how points are earned and spent',
            self::ManagePoints => 'See, give and take the points of customers',
        };
    }
}
