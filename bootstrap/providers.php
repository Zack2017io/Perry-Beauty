<?php

use App\Providers\AppServiceProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Core\Providers\AuthServiceProvider;
use Modules\Core\Providers\CoreServiceProvider;
use Modules\Inventory\Providers\InventoryServiceProvider;
use Modules\Storefront\Providers\StorefrontServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AuthServiceProvider::class,
    CatalogServiceProvider::class,
    InventoryServiceProvider::class,
    StorefrontServiceProvider::class,
];
