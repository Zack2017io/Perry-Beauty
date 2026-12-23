<?php

namespace Modules\Core\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Console\Commands\CreateUserCommand;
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

    public function boot(PermissionRegistry $registry): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->commands([CreateUserCommand::class]);

        Route::middleware('web')->group(__DIR__.'/../Routes/admin.php');

        foreach ($registry->values() as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->holdsPermissions([$permission]));
        }

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        View::composer('app', fn ($view) => $view->with('store', app(StoreSettings::class)->all()));
    }
}
