<?php

namespace Modules\Groups\Enums;

enum GroupPermission: string
{
    case ManageGroups = 'groups::groups::manage';
    case ManageMembers = 'groups::members::manage';

    public function label(): string
    {
        return match ($this) {
            self::ManageGroups => 'Set customer groups, their prices and their application forms',
            self::ManageMembers => 'Check applications to customer groups, with their documents',
        };
    }
}
