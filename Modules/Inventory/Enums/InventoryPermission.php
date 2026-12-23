<?php

namespace Modules\Inventory\Enums;

enum InventoryPermission: string
{
    case ViewStock = 'inventory::stock::view';
    case AdjustStock = 'inventory::stock::adjust';
    case ManageLocations = 'inventory::locations::manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewStock => 'View stock',
            self::AdjustStock => 'Change stock quantities',
            self::ManageLocations => 'Manage stock locations',
        };
    }
}
