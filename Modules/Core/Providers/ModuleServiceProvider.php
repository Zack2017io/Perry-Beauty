<?php

namespace Modules\Core\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * What every module's provider needs to load its own files.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    protected function loadModule(string $directory): void
    {
        $this->loadMigrationsFrom($directory.'/Database/Migrations');

        Route::middleware('admin')->prefix('admin')->name('admin.')->group($directory.'/Routes/admin.php');

        if (is_file($directory.'/Routes/shop.php')) {
            Route::middleware('shop')->name('shop.')->group($directory.'/Routes/shop.php');
        }
    }
}
