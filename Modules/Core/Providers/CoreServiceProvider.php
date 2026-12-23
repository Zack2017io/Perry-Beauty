<?php

namespace Modules\Core\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Modules\Core\Console\Commands\CreateUserCommand;
use Modules\Core\Http\Middleware\EnsureTwoFactorIsConfirmed;
use Modules\Core\Http\Middleware\EnsureUserIsActive;
use Modules\Core\Models\Role;
use Modules\Core\Policies\RolePolicy;
use Modules\Core\Policies\UserPolicy;
use Modules\Core\Services\ModuleSwitches;
use Modules\Core\Services\PermissionRegistry;
use Modules\Core\Services\StoreSettings;

class CoreServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(StoreSettings::class);
    }

    public function boot(): void
    {
        $this->defineAdminMiddleware();
        $this->loadModule(__DIR__.'/..');
        $this->commands([CreateUserCommand::class]);

        $this->registerPermissions();
        $this->shareStoreWithRootView();
    }

    /** Every module's admin routes use the "admin" group, so none can forget a check. */
    private function defineAdminMiddleware(): void
    {
        Route::middlewareGroup('admin', [
            'web',
            'auth:web',
            'auth.session',
            EnsureUserIsActive::class,
            EnsureTwoFactorIsConfirmed::class,
        ]);
    }

    private function registerPermissions(): void
    {
        foreach ($this->app->make(PermissionRegistry::class)->values() as $permission) {
            Gate::define($permission, fn (User $user): bool => app(ModuleSwitches::class)->allows($permission)
                && $user->holdsPermissions([$permission]));
        }

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
    }

    private function shareStoreWithRootView(): void
    {
        View::composer('app', fn ($view) => $view->with('store', app(StoreSettings::class)->all()));
    }
}
