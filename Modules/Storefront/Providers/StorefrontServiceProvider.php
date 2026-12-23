<?php

namespace Modules\Storefront\Providers;

use Illuminate\Support\Facades\Route;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Storefront\Http\Middleware\ShareShopLayout;

class StorefrontServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        // Every module's shop routes use this group. Modules can add to it.
        Route::middlewareGroup('shop', ['web', ShareShopLayout::class]);

        $this->loadModule(__DIR__.'/..');
    }
}
