<?php

namespace Modules\Catalog\Providers;

use Modules\Core\Providers\ModuleServiceProvider;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->loadModule(__DIR__.'/..');
    }
}
