<?php

namespace Modules\Ambassadors\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Modules\Ambassadors\Alerts\AmbassadorsAlert;
use Modules\Ambassadors\Http\Middleware\ShareAmbassadors;
use Modules\Ambassadors\Listeners\NoteReferral;
use Modules\Ambassadors\Listeners\UpdateCommission;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Sales\Events\OrderChanged;
use Modules\Sales\Events\OrderReserved;

class AmbassadorsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AmbassadorsAlert::class, 'admin.alerts');
    }

    public function boot(): void
    {
        Event::listen(OrderReserved::class, NoteReferral::class);
        Event::listen(OrderChanged::class, UpdateCommission::class);
        Route::pushMiddlewareToGroup('shop', ShareAmbassadors::class);

        $this->loadModule(__DIR__.'/..');
    }
}
