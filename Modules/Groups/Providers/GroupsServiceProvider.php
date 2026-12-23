<?php

namespace Modules\Groups\Providers;

use Illuminate\Support\Facades\Route;
use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Groups\Alerts\GroupApplicationsAlert;
use Modules\Groups\Http\Middleware\ShareGroup;
use Modules\Groups\Services\GroupTerms;
use Modules\Storefront\Services\BuyerTerms;

class GroupsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BuyerTerms::class, GroupTerms::class);
        $this->app->tag(GroupApplicationsAlert::class, 'admin.alerts');
    }

    public function boot(): void
    {
        Route::pushMiddlewareToGroup('shop', ShareGroup::class);

        $this->loadModule(__DIR__.'/..');
    }
}
