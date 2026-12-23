<?php

namespace Modules\Sales\Providers;

use Illuminate\Support\Facades\Route;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Sales\Alerts\OrdersToShipAlert;
use Modules\Sales\Http\Middleware\ShareBag;

class SalesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(OrdersToShipAlert::class, 'admin.alerts');
    }

    public function boot(): void
    {
        Route::pushMiddlewareToGroup('shop', ShareBag::class);

        $this->loadModule(__DIR__.'/..');
    }
}
