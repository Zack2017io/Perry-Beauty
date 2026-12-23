<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Modules\Core\Services\ModuleSwitches;
use Modules\Core\Services\PermissionRegistry;
use Modules\Core\Services\StoreSettings;

class HandleInertiaRequests extends Middleware
{
    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'store' => fn (StoreSettings $settings): array => [
                'name' => $settings->get('name'),
                'logoUrl' => $settings->logoUrl(),
                'currency' => $settings->get('default_currency'),
            ],
            'auth' => fn (PermissionRegistry $registry, ModuleSwitches $modules): ?array => ($user = $request->user('web')) ? [
                'name' => $user->name,
                'permissions' => array_values(array_filter(
                    $user->hasFullAccess() ? $registry->values() : $user->permissions(),
                    $modules->allows(...),
                )),
            ] : null,
        ];
    }
}
