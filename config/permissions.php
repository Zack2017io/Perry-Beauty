<?php

use Modules\Catalog\Enums\CatalogPermission;
use Modules\Core\Enums\CorePermission;
use Modules\Inventory\Enums\InventoryPermission;

/*
 * Every module lists its permission enum here. These are the only permissions a role can hold.
 */
return [
    CatalogPermission::class,
    InventoryPermission::class,
    CorePermission::class,
];
