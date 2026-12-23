<?php

use App\Providers\AppServiceProvider;
use Modules\Ambassadors\Providers\AmbassadorsServiceProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Core\Providers\AuthServiceProvider;
use Modules\Core\Providers\CoreServiceProvider;
use Modules\Customers\Providers\CustomersServiceProvider;
use Modules\Groups\Providers\GroupsServiceProvider;
use Modules\Inventory\Providers\InventoryServiceProvider;
use Modules\Loyalty\Providers\LoyaltyServiceProvider;
use Modules\Payments\Providers\PaymentsServiceProvider;
use Modules\Reviews\Providers\ReviewsServiceProvider;
use Modules\Sales\Providers\SalesServiceProvider;
use Modules\Storefront\Providers\StorefrontServiceProvider;
use Modules\Support\Providers\SupportServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AuthServiceProvider::class,
    CatalogServiceProvider::class,
    InventoryServiceProvider::class,
    StorefrontServiceProvider::class,
    CustomersServiceProvider::class,
    PaymentsServiceProvider::class,
    SalesServiceProvider::class,
    LoyaltyServiceProvider::class,
    AmbassadorsServiceProvider::class,
    GroupsServiceProvider::class,
    ReviewsServiceProvider::class,
    SupportServiceProvider::class,
];
