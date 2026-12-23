<?php

use Modules\Ambassadors\Enums\AmbassadorPermission;
use Modules\Catalog\Enums\CatalogPermission;
use Modules\Core\Enums\CorePermission;
use Modules\Customers\Enums\CustomerPermission;
use Modules\Groups\Enums\GroupPermission;
use Modules\Inventory\Enums\InventoryPermission;
use Modules\Loyalty\Enums\LoyaltyPermission;
use Modules\Payments\Enums\PaymentPermission;
use Modules\Reviews\Enums\ReviewPermission;
use Modules\Sales\Enums\SalesPermission;
use Modules\Storefront\Enums\StorefrontPermission;
use Modules\Support\Enums\SupportPermission;

/*
 * Every module lists its permission enum here. These are the only permissions a role can hold.
 */
return [
    SalesPermission::class,
    CustomerPermission::class,
    LoyaltyPermission::class,
    AmbassadorPermission::class,
    GroupPermission::class,
    PaymentPermission::class,
    ReviewPermission::class,
    SupportPermission::class,
    CatalogPermission::class,
    InventoryPermission::class,
    StorefrontPermission::class,
    CorePermission::class,
];
