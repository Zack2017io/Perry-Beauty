<?php

namespace Modules\Support\Providers;

use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Support\Alerts\OpenTicketsAlert;

class SupportServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(OpenTicketsAlert::class, 'admin.alerts');
    }

    public function boot(): void
    {
        $this->loadModule(__DIR__.'/..');
    }
}
