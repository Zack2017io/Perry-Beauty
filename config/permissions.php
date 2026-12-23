<?php

use Modules\Catalog\Enums\CatalogPermission;
use Modules\Core\Enums\CorePermission;
use Modules\Customers\Enums\CustomerPermission;
use Modules\Inventory\Enums\InventoryPermission;
use Modules\Sales\Enums\SalesPermission;
use Modules\Storefront\Enums\StorefrontPermission;

/*
 * Every module lists its permission enum here. These are the only permissions a role can hold.
 */
return [
    SalesPermission::class,
    CustomerPermission::class,
    CatalogPermission::class,
    InventoryPermission::class,
    StorefrontPermission::class,
    CorePermission::class,
];
