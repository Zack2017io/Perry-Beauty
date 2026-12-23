<?php

namespace Modules\Payments\Providers;

use Modules\Core\Providers\ModuleServiceProvider;

class PaymentsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->loadModule(__DIR__.'/..');
    }
}
