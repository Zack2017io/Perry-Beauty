<?php

namespace Modules\Loyalty\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Loyalty\Http\Middleware\ShareLoyalty;
use Modules\Loyalty\Listeners\UpdatePoints;
use Modules\Sales\Events\OrderChanged;

class LoyaltyServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        Event::listen(OrderChanged::class, UpdatePoints::class);
        Route::pushMiddlewareToGroup('shop', ShareLoyalty::class);

        $this->loadModule(__DIR__.'/..');
    }
}
