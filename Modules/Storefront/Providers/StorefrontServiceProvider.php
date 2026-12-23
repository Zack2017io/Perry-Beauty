<?php

namespace Modules\Storefront\Providers;

use Illuminate\Support\Facades\Route;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Storefront\Http\Middleware\ShareShopLayout;

class StorefrontServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->loadModule(__DIR__.'/..');

        Route::middleware(['web', ShareShopLayout::class])->name('shop.')->group(__DIR__.'/../Routes/shop.php');
    }
}
