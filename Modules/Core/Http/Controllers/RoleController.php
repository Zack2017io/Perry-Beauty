<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Http\Requests\RoleRequest;
use Modules\Core\Models\Role;
use Modules\Core\Services\Notify;
use Modules\Core\Services\PermissionRegistry;
use Modules\Core\Services\RoleService;

class RoleController
{
    public function __construct(
        private readonly RoleService $roleService,
        private readonly PermissionRegistry $permissions,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/roles/Index', [
            'roles' => Role::query()->withCount('users')->orderBy('name')->get()->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'fullAccess' => $role->full_access,
                'permissionCount' => count($role->permissions),
                'userCount' => $role->users_count,
                'canUpdate' => $request->user()->can('update', $role),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/roles/Form', ['role' => null, 'permissionGroups' => $this->permissions->grouped()]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $this->roleService->save($role = new Role, $request->toData());

        Notify::success("The {$role->name} role was created.");

        return to_route('admin.roles.index');
    }

    public function edit(Role $role): Response
    {
        return Inertia::render('admin/roles/Form', [
            'role' => [...$role->only(['id', 'name', 'permissions']), 'fullAccess' => $role->full_access],
            'permissionGroups' => $this->permissions->grouped(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->roleService->save($role, $request->toData());

        Notify::success("The {$role->name} role was updated.");

        return to_route('admin.roles.index');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            Notify::error('Remove this role from all users before deleting it.');

            return back();
        }

        $this->roleService->delete($role);

        Notify::success("The {$role->name} role was deleted.");

        return to_route('admin.roles.index');
    }
}
