<?php

namespace Modules\Core\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Console\Commands\CreateUserCommand;
use Modules\Core\Http\Middleware\EnsureTwoFactorIsConfirmed;
use Modules\Core\Http\Middleware\EnsureUserIsActive;
use Modules\Core\Models\Role;
use Modules\Core\Policies\RolePolicy;
use Modules\Core\Policies\UserPolicy;
use Modules\Core\Services\PermissionRegistry;
use Modules\Core\Services\StoreSettings;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(StoreSettings::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->commands([CreateUserCommand::class]);

        $this->registerRoutes();
        $this->registerPermissions();
        $this->shareStoreWithRootView();
    }

    /** Every module's admin routes use the "admin" group, so none can forget a check. */
    private function registerRoutes(): void
    {
        Route::middlewareGroup('admin', [
            'web',
            'auth:web',
            'auth.session',
            EnsureUserIsActive::class,
            EnsureTwoFactorIsConfirmed::class,
        ]);

        Route::middleware('admin')->prefix('admin')->name('admin.')->group(__DIR__.'/../Routes/admin.php');
    }

    private function registerPermissions(): void
    {
        foreach ($this->app->make(PermissionRegistry::class)->values() as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->holdsPermissions([$permission]));
        }

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
    }

    private function shareStoreWithRootView(): void
    {
        View::composer('app', fn ($view) => $view->with('store', app(StoreSettings::class)->all()));
    }
}
